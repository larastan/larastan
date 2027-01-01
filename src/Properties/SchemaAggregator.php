<?php

declare(strict_types=1);

namespace Larastan\Larastan\Properties;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Larastan\Larastan\Properties\Schema\MySqlDataTypeToPhpTypeConverter;
use Larastan\Larastan\SQL\SqlParser;
use Larastan\Larastan\SQL\SqlParserFailure;
use PhpParser;
use PhpParser\NodeFinder;
use PHPStan\Reflection\InitializerExprContext;
use PHPStan\Reflection\InitializerExprTypeResolver;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use ReflectionException;

use function array_key_exists;
use function array_merge;
use function class_basename;
use function count;
use function in_array;
use function is_string;
use function ltrim;
use function preg_match;
use function property_exists;
use function str_ends_with;
use function str_replace;
use function str_starts_with;
use function strlen;
use function strtolower;
use function strtoupper;
use function substr;
use function trim;

/** @see https://github.com/psalm/psalm-plugin-laravel/blob/master/src/Handlers/Eloquent/Schema/SchemaAggregator.php */
final class SchemaAggregator
{
    /** The methods of Blueprint, in lower case, that leave the columns as they are. */
    public const INDEX_METHODS = [
        'dropforeign',
        'dropfulltext',
        'dropindex',
        'dropprimary',
        'dropunique',
        'foreign',
        'fulltext',
        'index',
        'primary',
        'rawindex',
        'renameindex',
        'spatialindex',
        'unique',
        'dropspatialindex',
        'vectorindex',
    ];

    private readonly MySqlDataTypeToPhpTypeConverter $mySqlDataTypeToPhpTypeConverter;

    /** @param array<string, SchemaTable> $tables */
    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
        private readonly InitializerExprTypeResolver $initializerExprTypeResolver,
        private readonly SqlParser $sqlParser,
        public array $tables = [],
    ) {
        $this->mySqlDataTypeToPhpTypeConverter = new MySqlDataTypeToPhpTypeConverter();
    }

    /** @param  array<int, PhpParser\Node\Stmt> $stmts */
    public function addStatements(array $stmts): void
    {
        $nodeFinder = new NodeFinder();

        /** @var PhpParser\Node\Stmt\Class_[] $classes */
        $classes = $nodeFinder->findInstanceOf($stmts, PhpParser\Node\Stmt\Class_::class);

        foreach ($classes as $stmt) {
            $this->addClassStatements($stmt->stmts);
        }
    }

    /** @param  array<int, PhpParser\Node\Stmt> $stmts */
    private function addClassStatements(array $stmts): void
    {
        foreach ($stmts as $stmt) {
            if (
                ! ($stmt instanceof PhpParser\Node\Stmt\ClassMethod)
                || $stmt->name->name === 'down'
                || ! $stmt->stmts
            ) {
                continue;
            }

            $this->addUpMethodStatements($stmt->stmts);
        }
    }

    /** @param  PhpParser\Node\Stmt[] $stmts */
    private function addUpMethodStatements(array $stmts): void
    {
        $nodeFinder = new NodeFinder();
        $methods    = $nodeFinder->findInstanceOf($stmts, PhpParser\Node\Stmt\Expression::class);

        foreach ($methods as $stmt) {
            if (
                $stmt->expr instanceof PhpParser\Node\Expr\MethodCall
                && $stmt->expr->var instanceof PhpParser\Node\Expr\StaticCall
                && $stmt->expr->var->class instanceof PhpParser\Node\Name
                && $stmt->expr->var->name instanceof PhpParser\Node\Identifier
                && ($stmt->expr->var->name->toString() === 'connection' || $stmt->expr->var->name->toString() === 'setConnection')
                && ($stmt->expr->var->class->toCodeString() === '\Schema' || (new ObjectType('Illuminate\Support\Facades\Schema'))->isSuperTypeOf(new ObjectType($stmt->expr->var->class->toCodeString()))->yes())
            ) {
                $statement = $stmt->expr;
            } elseif (
                $stmt->expr instanceof PhpParser\Node\Expr\StaticCall
                && $stmt->expr->class instanceof PhpParser\Node\Name
                && $stmt->expr->name instanceof PhpParser\Node\Identifier
                && ($stmt->expr->class->toCodeString() === '\Schema' || (new ObjectType('Illuminate\Support\Facades\Schema'))->isSuperTypeOf(new ObjectType($stmt->expr->class->toCodeString()))->yes())
            ) {
                $statement = $stmt->expr;
            } else {
                $sql = $this->literalDatabaseStatement($stmt->expr);

                if ($sql !== null) {
                    $this->applyLiteralSql($sql);
                }

                continue;
            }

            if (! $statement->name instanceof PhpParser\Node\Identifier) {
                continue;
            }

            match ($statement->name->name) {
                'create' => $this->alterTable($statement, true),
                'table' => $this->alterTable($statement, false),
                'whenTableHasColumn', 'whenTableDoesntHaveColumn', 'whenTableHasIndex', 'whenTableDoesntHaveIndex' => $this->alterTable($statement, false, 2),
                'dropColumns' => $this->dropColumns($statement),
                'drop', 'dropIfExists' => $this->dropTable($statement),
                'rename' => $this->renameTableThroughStaticCall($statement),
                default => null,
            };
        }
    }

    /**
     * Migration parsing and cache restoration have no Scope to resolve the method signature.
     *
     * @internal
     */
    public static function schemaArgument(PhpParser\Node\Expr\StaticCall|PhpParser\Node\Expr\MethodCall $call, string $name, int $position): PhpParser\Node\Arg|null
    {
        foreach ($call->args as $index => $arg) {
            if (! $arg instanceof PhpParser\Node\Arg || $arg->unpack) {
                continue;
            }

            if ($arg->name !== null ? $arg->name->toString() === $name : $index === $position) {
                return $arg;
            }
        }

        return null;
    }

    private function alterTable(PhpParser\Node\Expr\StaticCall|PhpParser\Node\Expr\MethodCall $call, bool $creating, int $callbackPosition = 1): void
    {
        $table = self::schemaArgument($call, 'table', 0);

        if ($table === null) {
            return;
        }

        $tableName = $this->resolveName($table->value);

        if ($tableName === null) {
            return;
        }

        if ($creating) {
            $this->tables[$tableName] = new SchemaTable($tableName);
        }

        $updateClosure = self::schemaArgument($call, 'callback', $callbackPosition)?->value;

        if (
            ! ($updateClosure instanceof PhpParser\Node\Expr\Closure || $updateClosure instanceof PhpParser\Node\Expr\ArrowFunction)
            || count($updateClosure->params) < 1
            || ($updateClosure->params[0]->type instanceof PhpParser\Node\Name
                && ! (new ObjectType('Illuminate\Database\Schema\Blueprint'))->isSuperTypeOf(new ObjectType($updateClosure->params[0]->type->toCodeString()))->yes()
            )
        ) {
            return;
        }

        if (
            ! ($updateClosure->params[0]->var instanceof PhpParser\Node\Expr\Variable)
            || ! is_string($updateClosure->params[0]->var->name)
        ) {
            return;
        }

        $argName = $updateClosure->params[0]->var->name;

        $this->processColumnUpdates($tableName, $argName, $this->getUpdateStatements($updateClosure));
    }

    /**
     * @param  PhpParser\Node\Stmt[] $stmts
     *
     * @throws Exception
     */
    private function processColumnUpdates(string $tableName, string $argName, array $stmts): void
    {
        if (! isset($this->tables[$tableName])) {
            return;
        }

        $table = $this->tables[$tableName];

        foreach ($stmts as $stmt) {
            if (
                ! ($stmt instanceof PhpParser\Node\Stmt\Expression)
                || ! ($stmt->expr instanceof PhpParser\Node\Expr\MethodCall)
                || ! ($stmt->expr->name instanceof PhpParser\Node\Identifier)
            ) {
                continue;
            }

            $rootVar = $stmt->expr;

            $firstMethodCall = $rootVar;

            $nullable = false;
            $unsigned = false;

            while ($rootVar instanceof PhpParser\Node\Expr\MethodCall) {
                if ($rootVar->name instanceof PhpParser\Node\Identifier) {
                    if (
                        $rootVar->name->name === 'nullable'
                        && $this->getNullableArgumentValue($rootVar) === true
                    ) {
                        $nullable = true;
                    } elseif ($rootVar->name->name === 'unsigned') {
                        $unsigned = true;
                    }
                }

                $firstMethodCall = $rootVar;
                $rootVar         = $rootVar->var;
            }

            if (
                ! ($rootVar instanceof PhpParser\Node\Expr\Variable)
                || $rootVar->name !== $argName
                || ! ($firstMethodCall->name instanceof PhpParser\Node\Identifier)
            ) {
                continue;
            }

            $args      = $firstMethodCall->getArgs();
            $firstArg  = $args[0]->value ?? null;
            $secondArg = $args[1]->value ?? null;

            $droppingForeignId = $firstMethodCall->name->name === 'dropConstrainedForeignIdFor';

            if ($droppingForeignId) {
                if (! isset($args[0]) || $args[0]->unpack || ($args[1]->unpack ?? false)) {
                    continue;
                }

                if ($args[0]->name?->toString() === 'column') {
                    [$firstArg, $secondArg] = [$secondArg, $firstArg];
                }

                if ($firstArg === null) {
                    continue;
                }

                if ($secondArg !== null && ! ($secondArg instanceof PhpParser\Node\Expr\ConstFetch && $secondArg->name->toLowerString() === 'null')) {
                    $columnName = $this->resolveName($secondArg);

                    if ($columnName === null) {
                        continue;
                    }

                    if ($columnName !== '' && $columnName !== '0') {
                        $table->dropColumn($columnName);
                        continue;
                    }
                }
            }

            if ($droppingForeignId || in_array($firstMethodCall->name->name, ['foreignIdFor', 'foreignUuidFor', 'foreignUlidFor'], true)) {
                if (
                    $firstArg instanceof PhpParser\Node\Expr\ClassConstFetch
                    && $firstArg->class instanceof PhpParser\Node\Name
                ) {
                    $modelClass = $firstArg->class->toCodeString();
                } elseif ($firstArg instanceof PhpParser\Node\Scalar\String_) {
                    $modelClass = $firstArg->value;
                } else {
                    continue;
                }

                $modelInstance = $this->getModelInstance($modelClass);
                $columnName    = $modelInstance?->getForeignKey() ?? Str::snake(class_basename($modelClass)) . '_id';

                if ($droppingForeignId) {
                    $table->dropColumn($columnName);
                    continue;
                }

                if ($secondArg instanceof PhpParser\Node\Scalar\String_) {
                    $columnName = $secondArg->value;
                }

                if ($firstMethodCall->name->name === 'foreignIdFor') {
                    $type = $modelInstance === null ? null : $this->getModelReferenceType($modelInstance, $table);

                    if ($unsigned && ($type === null || $type === 'int')) {
                        $type = 'non-negative-int';
                    }
                } else {
                    $type = 'string';
                }

                $table->setColumn(new SchemaColumn($columnName, $type ?? 'int', $nullable));

                continue;
            }

            if (strtolower($firstMethodCall->name->name) === 'dropcolumn') {
                $droppedColumns = $firstArg instanceof PhpParser\Node\Expr\Array_ ? $firstArg->items : $args;

                foreach ($droppedColumns as $droppedColumn) {
                    $columnName = $this->resolveName($droppedColumn->value);

                    if ($columnName === null) {
                        continue;
                    }

                    $table->dropColumn($columnName);
                }

                continue;
            }

            $columnName = $firstArg === null ? null : $this->resolveName($firstArg);

            if ($columnName === null) {
                switch (strtolower($firstMethodCall->name->name)) {
                    case 'remembertoken':
                        $table->setColumn(new SchemaColumn('remember_token', 'string', true));
                        continue 2;

                    case 'dropremembertoken':
                        $table->dropColumn('remember_token');
                        continue 2;

                    case 'timestamps':
                    case 'timestampstz':
                    case 'datetimes':
                    case 'nullabletimestamps':
                    case 'nullabletimestampstz':
                        $table->setColumn(new SchemaColumn('created_at', 'string', true));
                        $table->setColumn(new SchemaColumn('updated_at', 'string', true));
                        continue 2;

                    case 'droptimestamps':
                    case 'droptimestampstz':
                        $table->dropColumn('created_at');
                        $table->dropColumn('updated_at');
                        continue 2;
                }

                $defaultsMap = [
                    'softDeletes' => 'deleted_at',
                    'softDeletesTz' => 'deleted_at',
                    'softDeletesDatetime' => 'deleted_at',
                    'dropSoftDeletes' => 'deleted_at',
                    'dropSoftDeletesTz' => 'deleted_at',
                    'uuid' => 'uuid',
                    'id' => 'id',
                    'ulid' => 'ulid',
                    'ipAddress' => 'ip_address',
                    'macAddress' => 'mac_address',
                ];

                if (! array_key_exists($firstMethodCall->name->name, $defaultsMap)) {
                    continue;
                }

                $columnName = $defaultsMap[$firstMethodCall->name->name];
            }

            $secondArgArray = null;

            if ($secondArg instanceof PhpParser\Node\Expr\Array_) {
                $secondArgArray = [];

                foreach ($secondArg->items as $arrayItem) {
                    if (! $arrayItem->value instanceof PhpParser\Node\Scalar\String_) {
                        continue;
                    }

                    $secondArgArray[] = $arrayItem->value->value;
                }
            }

            $this->processStatementAlterMethod(
                strtolower($firstMethodCall->name->name),
                $firstMethodCall,
                $table,
                $columnName,
                $nullable,
                $unsigned,
                $secondArg,
                $argName,
                $tableName,
                $secondArgArray,
                $stmt,
            );
        }
    }

    private function resolveName(PhpParser\Node\Expr $value): string|null
    {
        if ($value instanceof PhpParser\Node\Scalar\String_) {
            return $value->value;
        }

        if (
            ! $value instanceof PhpParser\Node\Expr\ClassConstFetch
            || ! $value->class instanceof PhpParser\Node\Name\FullyQualified
            || ! $value->name instanceof PhpParser\Node\Identifier
            || ! $this->reflectionProvider->hasClass($value->class->name)
        ) {
            return null;
        }

        $class = $this->reflectionProvider->getClass($value->class->name);

        if (
            ! $class->hasConstant($value->name->toString())
            || ($class->isEnum() && $class->hasEnumCase($value->name->toString()))
        ) {
            return null;
        }

        $constant          = $class->getConstant($value->name->toString());
        $constantValueType = $this->initializerExprTypeResolver->getType(
            $constant->getValueExpr(),
            InitializerExprContext::fromClassReflection($constant->getDeclaringClass()),
        );

        if ($constantValueType->getConstantStrings() === []) {
            return null;
        }

        return $constantValueType->getConstantStrings()[0]->getValue();
    }

    private function dropColumns(PhpParser\Node\Expr\StaticCall|PhpParser\Node\Expr\MethodCall $call): void
    {
        $table   = self::schemaArgument($call, 'table', 0);
        $columns = self::schemaArgument($call, 'columns', 1);

        if ($table === null || $columns === null) {
            return;
        }

        $tableName = $this->resolveName($table->value);

        if ($tableName === null || ! isset($this->tables[$tableName])) {
            return;
        }

        foreach ($columns->value instanceof PhpParser\Node\Expr\Array_ ? $columns->value->items : [$columns] as $column) {
            $columnName = $this->resolveName($column->value);

            if ($columnName === null) {
                continue;
            }

            $this->tables[$tableName]->dropColumn($columnName);
        }
    }

    private function dropTable(PhpParser\Node\Expr\StaticCall|PhpParser\Node\Expr\MethodCall $call): void
    {
        if (
            ! isset($call->args[0])
            || ! $call->getArgs()[0]->value instanceof PhpParser\Node\Scalar\String_
        ) {
            return;
        }

        $tableName = $call->getArgs()[0]->value->value;

        unset($this->tables[$tableName]);
    }

    private function renameTableThroughStaticCall(PhpParser\Node\Expr\StaticCall|PhpParser\Node\Expr\MethodCall $call): void
    {
        if (
            ! isset($call->args[0], $call->args[1])
            || ! $call->getArgs()[0]->value instanceof PhpParser\Node\Scalar\String_
            || ! $call->getArgs()[1]->value instanceof PhpParser\Node\Scalar\String_
        ) {
            return;
        }

        $oldTableName = $call->getArgs()[0]->value->value;
        $newTableName = $call->getArgs()[1]->value->value;

        $this->renameTable($oldTableName, $newTableName);
    }

    private function renameTableThroughMethodCall(SchemaTable $oldTable, PhpParser\Node\Expr\MethodCall $call): void
    {
        if (
            ! isset($call->args[0])
            || ! $call->getArgs()[0]->value instanceof PhpParser\Node\Scalar\String_
        ) {
            return;
        }

        /** @var PhpParser\Node\Scalar\String_ $methodCallArgument */
        $methodCallArgument = $call->getArgs()[0]->value;

        $oldTableName = $oldTable->name;
        $newTableName = $methodCallArgument->value;

        $this->renameTable($oldTableName, $newTableName);
    }

    private function renameTable(string $oldTableName, string $newTableName): void
    {
        if (! isset($this->tables[$oldTableName])) {
            return;
        }

        $table = $this->tables[$oldTableName];

        unset($this->tables[$oldTableName]);

        $table->name = $newTableName;

        $this->tables[$newTableName] = $table;
    }

    private function getModelInstance(string $modelClass): Model|null
    {
        if (! $this->reflectionProvider->hasClass($modelClass)) {
            return null;
        }

        $classReflection = $this->reflectionProvider->getClass($modelClass);

        if (! $classReflection->is(Model::class)) {
            return null;
        }

        try {
            return ModelHelper::newInstanceWithoutConstructor($classReflection);
        } catch (ReflectionException) {
            return null;
        }
    }

    private function getModelReferenceType(Model $modelInstance, SchemaTable $referencingTable): string|null
    {
        $tableName = $modelInstance->getTable();

        $referencingTable->addReference($tableName, $this->tables[$tableName] ?? null);

        if (! array_key_exists($tableName, $this->tables)) {
            return null;
        }

        $table  = $this->tables[$tableName];
        $column = $modelInstance->getKeyName();

        if (! array_key_exists($column, $table->columns)) {
            return null;
        }

        return $table->columns[$column]->readableType;
    }

    private function getNullableArgumentValue(PhpParser\Node\Expr\MethodCall $rootVar): bool
    {
        if (! array_key_exists(0, $rootVar->args)) {
            return true;
        }

        $arg = $rootVar->args[0];

        if (! ($arg instanceof PhpParser\Node\Arg)) {
            return true;
        }

        $argExpression = $arg->value;

        if (! ($argExpression instanceof PhpParser\Node\Expr\ConstFetch)) {
            return true;
        }

        return $argExpression->name->getFirst() === 'true';
    }

    /** @return PhpParser\Node\Stmt\Expression[] */
    private function getUpdateStatements(PhpParser\Node\Expr $updateClosure): array
    {
        if ($updateClosure instanceof PhpParser\Node\Expr\ArrowFunction) {
            return [new PhpParser\Node\Stmt\Expression($updateClosure->expr)];
        }

        if (! property_exists($updateClosure, 'stmts')) {
            return [];
        }

        $statements = [];
        $nodeFinder = new NodeFinder();

        foreach ($updateClosure->stmts as $updateStatement) {
            if ($updateStatement instanceof PhpParser\Node\Stmt\If_) {
                $statements = array_merge(
                    $statements,
                    $nodeFinder->findInstanceOf($updateStatement, PhpParser\Node\Stmt\Expression::class),
                );

                continue;
            }

            $statements[] = $updateStatement;
        }

        return $statements;
    }

    /**
     * @param array<int, mixed>|null $secondArgArray
     *
     * @throws Exception
     */
    private function processStatementAlterMethod(
        string $method,
        PhpParser\Node\Expr\MethodCall|null $firstMethodCall,
        SchemaTable $table,
        string $columnName,
        bool $nullable,
        bool $unsigned,
        mixed $secondArg,
        PhpParser\Node\Expr|string $argName,
        string $tableName,
        array|null $secondArgArray,
        PhpParser\Node\Stmt\Expression $stmt,
    ): void {
        if (in_array($method, self::INDEX_METHODS, true)) {
            return;
        }

        switch ($method) {
            case 'addcolumn':
                $this->processStatementAlterMethod(
                    strtolower($firstMethodCall->args[0]->value->value ?? ''),
                    null,
                    $table,
                    $firstMethodCall->args[1]->value->value ?? '',
                    $nullable,
                    $unsigned,
                    $secondArg,
                    $argName,
                    $tableName,
                    $secondArgArray,
                    $stmt,
                );

                return;

            case 'integer':
            case 'tinyinteger':
            case 'smallinteger':
            case 'mediuminteger':
            case 'biginteger':
                $columnType = $unsigned ? 'non-negative-int' : 'int';
                $table->setColumn(new SchemaColumn($columnName, $columnType, $nullable));

                return;

            case 'year':
                // MySQL flags YEAR as ZEROFILL, so pdo_mysql returns it as a string; other grammars create an integer column.
                $table->setColumn(new SchemaColumn($columnName, 'int|numeric-string', $nullable));

                return;

            case 'increments':
            case 'id':
            case 'unsignedbiginteger':
            case 'unsignedinteger':
            case 'unsignedmediuminteger':
            case 'unsignedsmallinteger':
            case 'unsignedtinyinteger':
            case 'integerincrements':
            case 'mediumincrements':
            case 'smallincrements':
            case 'tinyincrements':
            case 'bigincrements':
            case 'foreignid':
                $table->setColumn(new SchemaColumn($columnName, 'non-negative-int', $nullable));

                return;

            case 'char':
            case 'datetimetz':
            case 'date':
            case 'datetime':
            case 'foreignulid':
            case 'foreignuuid':
            case 'ipaddress':
            case 'json':
            case 'jsonb':
            case 'linestring':
            case 'longtext':
            case 'macaddress':
            case 'mediumtext':
            case 'multilinestring':
            case 'string':
            case 'text':
            case 'time':
            case 'timestamp':
            case 'timestamptz':
            case 'timetz':
            case 'ulid':
            case 'uuid':
            case 'binary':
                $table->setColumn(new SchemaColumn($columnName, 'string', $nullable));

                return;

            case 'boolean':
                $table->setColumn(new SchemaColumn($columnName, 'bool', $nullable));

                return;

            case 'geometry':
            case 'geometrycollection':
            case 'multipoint':
            case 'multipolygon':
            case 'multipolygonz':
            case 'point':
            case 'polygon':
            case 'computed':
                $table->setColumn(new SchemaColumn($columnName, 'mixed', $nullable));

                return;

            case 'double':
            case 'float':
            case 'unsigneddecimal':
            case 'decimal':
                $table->setColumn(new SchemaColumn($columnName, 'float', $nullable));

                return;

            case 'after':
                if (
                    ($secondArg instanceof PhpParser\Node\Expr\Closure || $secondArg instanceof PhpParser\Node\Expr\ArrowFunction)
                    && count($secondArg->params) > 0
                    && $secondArg->params[0]->var instanceof PhpParser\Node\Expr\Variable
                    && ! ($secondArg->params[0]->var->name instanceof PhpParser\Node\Expr)
                ) {
                    $argName = $secondArg->params[0]->var->name;
                    $stmts   = $secondArg instanceof PhpParser\Node\Expr\ArrowFunction
                        ? $this->getUpdateStatements($secondArg)
                        : $secondArg->stmts;
                    $this->processColumnUpdates($tableName, $argName, $stmts);
                }

                return;

            case 'dropconstrainedforeignid':
            case 'dropifexists':
            case 'dropsoftdeletes':
            case 'dropsoftdeletestz':
            case 'removecolumn':
            case 'drop':
                $table->dropColumn($columnName);

                return;

            case 'dropmorphs':
                $table->dropColumn($columnName . '_type');
                $table->dropColumn($columnName . '_id');

                return;

            case 'enum':
                $table->setColumn(new SchemaColumn($columnName, 'enum', $nullable, $secondArgArray));

                return;

            case 'morphs':
                $table->setColumn(new SchemaColumn($columnName . '_type', 'string', $nullable));
                $table->setColumn(new SchemaColumn($columnName . '_id', 'int', $nullable));

                return;

            case 'nullablemorphs':
                $table->setColumn(new SchemaColumn($columnName . '_type', 'string', true));
                $table->setColumn(new SchemaColumn($columnName . '_id', 'int', true));

                return;

            case 'nullablenumericmorphs':
                $table->setColumn(new SchemaColumn($columnName . '_type', 'string', true));
                $table->setColumn(new SchemaColumn($columnName . '_id', 'non-negative-int', true));

                return;

            case 'nullableulidmorphs':
            case 'nullableuuidmorphs':
                $table->setColumn(new SchemaColumn($columnName . '_type', 'string', true));
                $table->setColumn(new SchemaColumn($columnName . '_id', 'string', true));

                return;

            case 'numericmorphs':
                $table->setColumn(new SchemaColumn($columnName . '_type', 'string', $nullable));
                $table->setColumn(new SchemaColumn($columnName . '_id', 'non-negative-int', $nullable));

                return;

            case 'rename':
                /** @var PhpParser\Node\Expr\MethodCall $methodCall */
                $methodCall = $stmt->expr;
                $this->renameTableThroughMethodCall($table, $methodCall);

                return;

            case 'renamecolumn':
                if ($secondArg instanceof PhpParser\Node\Scalar\String_) {
                    $table->renameColumn($columnName, $secondArg->value);
                }

                return;

            case 'set':
                $table->setColumn(new SchemaColumn($columnName, 'set', $nullable, $secondArgArray));

                return;

            case 'softdeletestz':
            case 'softdeletesdatetime':
            case 'softdeletes':
                $table->setColumn(new SchemaColumn($columnName, 'string', true));

                return;

            case 'ulidmorphs':
            case 'uuidmorphs':
                $table->setColumn(new SchemaColumn($columnName . '_type', 'string', $nullable));
                $table->setColumn(new SchemaColumn($columnName . '_id', 'string', $nullable));

                return;

            default:
                // We know a property exists with a name, we just don't know its type.
                $table->setColumn(new SchemaColumn($columnName, 'mixed', $nullable));
        }
    }

    private function literalDatabaseStatement(PhpParser\Node\Expr $expr): string|null
    {
        if ($expr instanceof PhpParser\Node\Expr\StaticCall) {
            return $this->literalFromDatabaseCall($expr->class, $expr->name, $expr);
        }

        if (
            ! $expr instanceof PhpParser\Node\Expr\MethodCall
            || ! $expr->var instanceof PhpParser\Node\Expr\StaticCall
        ) {
            return null;
        }

        $connection = $expr->var;

        if (
            ! $connection->name instanceof PhpParser\Node\Identifier
            || ! in_array(strtolower($connection->name->toString()), ['connection', 'setconnection'], true)
        ) {
            return null;
        }

        return $this->literalFromDatabaseCall($connection->class, $expr->name, $expr);
    }

    private function literalFromDatabaseCall(
        PhpParser\Node $class,
        PhpParser\Node $name,
        PhpParser\Node\Expr\StaticCall|PhpParser\Node\Expr\MethodCall $call,
    ): string|null {
        if (
            ! $class instanceof PhpParser\Node\Name
            || ! $name instanceof PhpParser\Node\Identifier
            || ! in_array(strtolower($name->toString()), ['statement', 'unprepared'], true)
            || ! $this->isDatabaseFacade($class)
            || ! isset($call->args[0])
            || ! $call->getArgs()[0]->value instanceof PhpParser\Node\Scalar\String_
        ) {
            return null;
        }

        return $call->getArgs()[0]->value->value;
    }

    private function isDatabaseFacade(PhpParser\Node\Name $class): bool
    {
        $code = $class->toCodeString();

        if ($code === '\DB' || $code === 'DB' || $code === '\Illuminate\Support\Facades\DB') {
            return true;
        }

        return (new ObjectType('Illuminate\Support\Facades\DB'))
            ->isSuperTypeOf(new ObjectType(ltrim($code, '\\')))
            ->yes();
    }

    private function applyLiteralSql(string $sql): void
    {
        foreach ($this->splitSqlStatements($sql) as [$rawStatement, $normalizedStatement]) {
            if ($this->applyLiteralAlterTableStatement($normalizedStatement)) {
                continue;
            }

            try {
                $definitions = $this->sqlParser->parseTables($rawStatement);
            } catch (SqlParserFailure) {
                continue;
            }

            foreach ($definitions as $definition) {
                if (array_key_exists($definition->name, $this->tables)) {
                    continue;
                }

                $table = new SchemaTable($definition->name);

                foreach ($definition->columns as $column) {
                    $table->setColumn(new SchemaColumn(
                        $column->name,
                        $this->mySqlDataTypeToPhpTypeConverter->convert($column->type, $column->typeOptions, $column->values),
                        $column->nullable,
                    ));
                }

                $this->tables[$definition->name] = $table;
            }
        }
    }

    /** @return list<array{string, string}> */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $raw        = '';
        $normalized = '';
        $length     = strlen($sql);
        $quote      = null;
        $dollarTag  = null;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($dollarTag !== null) {
                $tagLength = strlen($dollarTag);

                if (substr($sql, $i, $tagLength) === $dollarTag) {
                    $raw        .= $dollarTag;
                    $normalized .= $dollarTag;
                    $i          += $tagLength - 1;
                    $dollarTag   = null;
                } else {
                    $raw        .= $char;
                    $normalized .= $char;
                }

                continue;
            }

            if ($quote !== null) {
                $raw        .= $char;
                $normalized .= $char;

                if ($char === '\\' && $quote === "'" && $next !== '') {
                    $raw        .= $next;
                    $normalized .= $next;
                    $i++;
                } elseif ($char === $quote) {
                    if ($next === $quote) {
                        $raw        .= $next;
                        $normalized .= $next;
                        $i++;
                    } else {
                        $quote = null;
                    }
                }

                continue;
            }

            if ($char === '-' && $next === '-') {
                $raw        .= '--';
                $normalized .= ' ';
                $i          += 2;

                while ($i < $length && $sql[$i] !== "\n") {
                    $raw .= $sql[$i];
                    $i++;
                }

                if ($i < $length) {
                    $raw .= $sql[$i];
                }

                continue;
            }

            if ($char === '/' && $next === '*') {
                $raw        .= '/*';
                $normalized .= ' ';
                $i          += 2;
                $depth       = 1;

                while ($i < $length && $depth > 0) {
                    if ($sql[$i] === '/' && $i + 1 < $length && $sql[$i + 1] === '*') {
                        $raw .= '/*';
                        $depth++;
                        $i += 2;

                        continue;
                    }

                    if ($sql[$i] === '*' && $i + 1 < $length && $sql[$i + 1] === '/') {
                        $raw .= '*/';
                        $depth--;
                        $i += 2;

                        continue;
                    }

                    $raw .= $sql[$i];
                    $i++;
                }

                $i--;

                continue;
            }

            $prevChar = $i > 0 ? $sql[$i - 1] : '';

            if (
                $char === '$'
                && ($prevChar === '' || preg_match('/[A-Za-z0-9_$]/', $prevChar) !== 1)
                && preg_match('/^\$(?:[A-Za-z_][A-Za-z0-9_]*)?\$/', substr($sql, $i), $tagMatches) === 1
            ) {
                $dollarTag   = $tagMatches[0];
                $raw        .= $dollarTag;
                $normalized .= $dollarTag;
                $i          += strlen($dollarTag) - 1;

                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $quote       = $char;
                $raw        .= $char;
                $normalized .= $char;

                continue;
            }

            if ($char === ';') {
                $trimmedRaw        = trim($raw);
                $trimmedNormalized = trim($normalized);

                if ($trimmedRaw !== '') {
                    $statements[] = [$trimmedRaw, $trimmedNormalized];
                }

                $raw        = '';
                $normalized = '';

                continue;
            }

            $raw        .= $char;
            $normalized .= $char;
        }

        $trimmedRaw        = trim($raw);
        $trimmedNormalized = trim($normalized);

        if ($trimmedRaw !== '') {
            $statements[] = [$trimmedRaw, $trimmedNormalized];
        }

        return $statements;
    }

    private function applyLiteralAlterTableStatement(string $statement): bool
    {
        $identifier = '(?:"(?:[^"]|"")+"|`(?:[^`]|``)+`|[A-Za-z_][A-Za-z0-9_$]*)';
        $pattern    = '/^ALTER\s+TABLE\s+(?:IF\s+EXISTS\s+)?(?:ONLY\s+)?'
            . '(?:(?<sourceSchema>' . $identifier . ')\s*\.\s*)?'
            . '(?<sourceTable>' . $identifier . ')\s+'
            . '(?<action>SET\s+SCHEMA|RENAME\s+TO)\s+'
            . '(?<target>' . $identifier . ')$/is';

        if (preg_match($pattern, $statement, $matches) !== 1) {
            return false;
        }

        $rawSourceSchema       = $matches['sourceSchema'];
        $sourceIsDefaultPublic = $rawSourceSchema !== '' && $this->isDefaultPublicSchema($rawSourceSchema);
        $sourceSchema          = $rawSourceSchema !== ''
            ? ($sourceIsDefaultPublic ? 'public' : $this->unquoteSqlIdentifier($rawSourceSchema))
            : null;
        $sourceTable           = $this->unquoteSqlIdentifier($matches['sourceTable']);
        $target                = $this->unquoteSqlIdentifier($matches['target']);

        $renameSchema = null;

        if ($sourceSchema !== null) {
            $qualifiedKey = $sourceSchema . '.' . $sourceTable;

            if (array_key_exists($qualifiedKey, $this->tables)) {
                $sourceKey    = $qualifiedKey;
                $renameSchema = $sourceSchema;
            } elseif ($sourceIsDefaultPublic && array_key_exists($sourceTable, $this->tables)) {
                $sourceKey = $sourceTable;
            } else {
                return true;
            }
        } elseif (array_key_exists($sourceTable, $this->tables)) {
            $sourceKey = $sourceTable;
        } else {
            return true;
        }

        if (str_starts_with(strtoupper($matches['action']), 'SET')) {
            if ($this->isDefaultPublicSchema($matches['target'])) {
                $targetKey = $renameSchema !== null && $sourceIsDefaultPublic
                    ? 'public.' . $sourceTable
                    : $sourceTable;
            } else {
                $targetKey = $target . '.' . $sourceTable;
            }
        } else {
            $targetKey = $renameSchema !== null
                ? $renameSchema . '.' . $target
                : $target;
        }

        $this->renameTable($sourceKey, $targetKey);

        return true;
    }

    private function isDefaultPublicSchema(string $rawIdentifier): bool
    {
        if (str_starts_with($rawIdentifier, '"')) {
            return $this->unquoteSqlIdentifier($rawIdentifier) === 'public';
        }

        return strtolower($this->unquoteSqlIdentifier($rawIdentifier)) === 'public';
    }

    private function unquoteSqlIdentifier(string $identifier): string
    {
        if (str_starts_with($identifier, '"') && strlen($identifier) >= 2 && str_ends_with($identifier, '"')) {
            return str_replace('""', '"', substr($identifier, 1, -1));
        }

        if (str_starts_with($identifier, '`') && strlen($identifier) >= 2 && str_ends_with($identifier, '`')) {
            return str_replace('``', '`', substr($identifier, 1, -1));
        }

        return $identifier;
    }
}
