<?php

declare(strict_types=1);

namespace Larastan\Larastan\Properties;

use Larastan\Larastan\SQL\SqlParser;
use Larastan\Larastan\SQL\SqlParserFailure;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use SplFileInfo;

use function hash;
use function in_array;
use function is_array;
use function ksort;
use function serialize;

/**
 * Fingerprints what the migrations and the schema dumps say about each table, without working out
 * the columns.
 *
 * It runs when the result cache is restored, before the application is booted. SchemaAggregator
 * cannot run then: it resolves types and calls methods of the models, which can need the
 * application. Only the syntax is read here, so the result is the same before and after the boot.
 * What the syntax does not tell counts as a change: a table analysed again for nothing costs less
 * than one that is not.
 *
 * @internal
 */
#[AutowiredService]
final readonly class SchemaFingerprinter
{
    /** The statements whose table is not known from the syntax. They can change any table. */
    private const ANY_TABLE = '';

    /** The methods of Schema that alter the columns of a table, with the position of their Blueprint callback. */
    private const ALTER_METHODS = [
        'table' => 1,
        'whentablehascolumn' => 2,
        'whentabledoesnthavecolumn' => 2,
        'whentablehasindex' => 2,
        'whentabledoesnthaveindex' => 2,
    ];

    private NodeFinder $nodeFinder;

    public function __construct(
        private MigrationHelper $migrationHelper,
        private SquashedMigrationHelper $squashedMigrationHelper,
        #[AutowiredParameter(ref: '@sqlParser')]
        private SqlParser $sqlParser,
    ) {
        $this->nodeFinder = new NodeFinder();
    }

    /**
     * The hashes of the statements about each table, in the order they run. The ones about a table
     * that is not known are under an empty name.
     *
     * @param SplFileInfo[] $migrationFiles
     * @param SplFileInfo[] $schemaFiles
     *
     * @return array<string, list<string>>
     */
    public function fingerprint(array $migrationFiles, array $schemaFiles): array
    {
        $tables = [];

        foreach ($this->squashedMigrationHelper->tablesFromSchemaFiles($schemaFiles) as $table) {
            $tables[$table->name][] = $this->hash($table);
        }

        foreach ($this->migrationHelper->parseMigrationFiles($migrationFiles) as $fileName => $stmts) {
            $position = 0;

            foreach ($this->nodeFinder->findInstanceOf($stmts, Node\Stmt\ClassLike::class) as $class) {
                // A table name can change without changing the statement that references the constant.
                foreach ($class->getConstants() as $constant) {
                    $tables[self::ANY_TABLE][] = $this->hash([$class->namespacedName?->toString(), $this->normalize($constant)]);
                }

                if (! $class instanceof Node\Stmt\Class_) {
                    continue;
                }

                foreach ($class->getMethods() as $method) {
                    if ($method->name->name === 'down') {
                        continue;
                    }

                    foreach ($this->nodeFinder->findInstanceOf($method->stmts ?? [], Node\Stmt\Expression::class) as $statement) {
                        $this->addStatement($tables, $fileName, $position, $statement->expr);
                    }
                }
            }
        }

        ksort($tables);

        return $tables;
    }

    /** @param array<string, list<string>> $tables */
    private function addStatement(array &$tables, string $fileName, int &$position, Node\Expr $call): void
    {
        // Schema::table() or Schema::connection()->table(). Whether the class is the Schema facade is
        // not checked, that needs its parents.
        if (
            ! ($call instanceof Node\Expr\StaticCall || ($call instanceof Node\Expr\MethodCall && $call->var instanceof Node\Expr\StaticCall))
            || ! $call->name instanceof Node\Identifier
            || $call->isFirstClassCallable()
            || ! isset($call->getArgs()[0])
        ) {
            return;
        }

        $method   = $call->name->toLowerString();
        $argument = $call->getArgs()[0]->value;

        if (in_array($method, ['statement', 'unprepared'], true)) {
            if ($argument instanceof Node\Scalar\String_) {
                $this->addSql($tables, $fileName, $position, $argument->value);
            }

            return;
        }

        $callbackPosition = self::ALTER_METHODS[$method] ?? null;

        if ($callbackPosition === null && ! in_array($method, ['create', 'drop', 'dropifexists', 'dropcolumns', 'rename'], true)) {
            return;
        }

        if ($method === 'rename') {
            $blueprint = $call->getArgs()[1]->value ?? null;
        } else {
            $argument  = SchemaAggregator::schemaArgument($call, 'table', 0)?->value;
            $blueprint = $callbackPosition !== null || $method === 'create'
                ? SchemaAggregator::schemaArgument($call, 'callback', $callbackPosition ?? 1)?->value
                : null;
        }

        if ($argument instanceof Node\Scalar\String_) {
            $tableName = $argument->value;
        } elseif ($argument instanceof Node\Expr\ClassConstFetch) {
            $tableName = self::ANY_TABLE;
        } else {
            // SchemaAggregator does not read it either
            return;
        }

        if ($callbackPosition !== null && $blueprint !== null && $this->changesNoColumn($blueprint)) {
            return;
        }

        // foreignIdFor() depends on which tables already exist, even within the same migration.
        $hash = $this->hash([$fileName, $position++, $this->normalize($call)]);

        $tables[$tableName][] = $hash;

        foreach ($this->findNewNames($method, $blueprint) as $newName) {
            // The columns move to the new name, so what gave them moves too
            $history = $tableName === self::ANY_TABLE ? [$this->hash($tables)] : $tables[$tableName];

            $tables[$newName] = [...$tables[$newName] ?? [], ...$history];
        }
    }

    /** @param array<string, list<string>> $tables */
    private function addSql(array &$tables, string $fileName, int &$position, string $sql): void
    {
        try {
            $definitions = $this->sqlParser->parseTables($sql);
        } catch (SqlParserFailure) {
            return;
        }

        foreach ($definitions as $definition) {
            $tables[$definition->name][] = $this->hash([$fileName, $position++, $definition]);
        }
    }

    /** Whether each statement in the closure given to Schema::table() is about an index. */
    private function changesNoColumn(Node\Expr $blueprint): bool
    {
        if ($blueprint instanceof Node\Expr\ArrowFunction) {
            return $this->isIndexCall($blueprint->expr);
        }

        if (! $blueprint instanceof Node\Expr\Closure) {
            return false;
        }

        foreach ($this->nodeFinder->findInstanceOf($blueprint->stmts, Node\Stmt\Expression::class) as $statement) {
            if (! $this->isIndexCall($statement->expr)) {
                return false;
            }
        }

        return true;
    }

    private function isIndexCall(Node\Expr $expr): bool
    {
        while ($expr instanceof Node\Expr\MethodCall && $expr->var instanceof Node\Expr\MethodCall) {
            $expr = $expr->var;
        }

        return $expr instanceof Node\Expr\MethodCall
            && $expr->var instanceof Node\Expr\Variable
            && $expr->name instanceof Node\Identifier
            && in_array($expr->name->toLowerString(), SchemaAggregator::INDEX_METHODS, true);
    }

    /** @return list<string> */
    private function findNewNames(string $method, Node\Expr|null $argument): array
    {
        if ($argument === null) {
            return [];
        }

        if ($method === 'rename') {
            return $argument instanceof Node\Scalar\String_ ? [$argument->value] : [];
        }

        $newNames = [];

        foreach ($this->nodeFinder->findInstanceOf([$argument], Node\Expr\MethodCall::class) as $call) {
            if (! $call->name instanceof Node\Identifier || $call->name->toLowerString() !== 'rename' || $call->isFirstClassCallable()) {
                continue;
            }

            $newName = $call->getArgs()[0]->value ?? null;

            if (! ($newName instanceof Node\Scalar\String_)) {
                continue;
            }

            $newNames[] = $newName->value;
        }

        return $newNames;
    }

    /** The syntax without the comments, the positions and the formatting, which are attributes of the nodes. */
    private function normalize(mixed $value): mixed
    {
        if ($value instanceof Node) {
            $normalized = [$value->getType()];

            foreach ($value->getSubNodeNames() as $name) {
                $normalized[$name] = $this->normalize($value->{$name});
            }

            return $normalized;
        }

        if (! is_array($value)) {
            return $value;
        }

        $normalized = [];

        foreach ($value as $item) {
            // Holds a comment at the end of a block
            if ($item instanceof Node\Stmt\Nop) {
                continue;
            }

            $normalized[] = $this->normalize($item);
        }

        return $normalized;
    }

    private function hash(mixed $value): string
    {
        return hash('xxh128', serialize($value));
    }
}
