<?php

declare(strict_types=1);

namespace Larastan\Larastan\Properties;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Larastan\Larastan\Reflection\ReflectionHelper;
use PHPStan\Analyser\DeclarationDependencyTracker;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Reflection\ClassReflection;
use PHPStan\ShouldNotHappenException;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use ReflectionException;

use function array_key_exists;
use function array_keys;
use function array_map;
use function array_unique;
use function count;
use function in_array;
use function is_string;
use function method_exists;

#[AutowiredService]
class ModelPropertyHelper
{
    /** @var array<string, SchemaTable> */
    private array $tables = [];

    private bool $migrationsLoaded = false;

    /** @var list<string>|null */
    private array|null $migrationPaths = null;

    /** @var list<string>|null */
    private array|null $schemaPaths = null;

    /** @var array<string, bool> */
    private array $accessorCache = [];

    private ObjectType|null $attributeType = null;

    private GenericObjectType|null $genericAttributeType = null;

    public function __construct(
        private readonly TypeStringResolver $stringResolver,
        private readonly MigrationHelper $migrationHelper,
        private readonly SquashedMigrationHelper $squashedMigrationHelper,
        private readonly ModelCastHelper $modelCastHelper,
        private readonly MigrationCache $migrationCache,
        private readonly DeclarationDependencyTracker $declarationDependencyTracker,
    ) {
    }

    /**
     * Determine if the model has a database property.
     */
    public function hasDatabaseProperty(ClassReflection|string $classReflectionOrTable, string $propertyName): bool
    {
        if (! $this->migrationsLoaded()) {
            $this->loadMigrations();
        }

        if (is_string($classReflectionOrTable)) {
            if (! array_key_exists($classReflectionOrTable, $this->tables)) {
                return false;
            }

            return array_key_exists($propertyName, $this->tables[$classReflectionOrTable]->columns);
        }

        if (! $classReflectionOrTable->is(Model::class)) {
            return false;
        }

        if ($classReflectionOrTable->isAbstract()) {
            return false;
        }

        if (ReflectionHelper::hasPropertyTag($classReflectionOrTable, $propertyName)) {
            return false;
        }

        try {
            $modelInstance = ModelHelper::newInstanceWithoutConstructor($classReflectionOrTable);
        } catch (ReflectionException) {
            return false;
        }

        if ($propertyName === $modelInstance->getKeyName()) {
            return true;
        }

        $tableName = $modelInstance->getTable();

        $this->trackSchemaDependency($classReflectionOrTable, $tableName);

        if (! array_key_exists($tableName, $this->tables)) {
            return false;
        }

        return array_key_exists($propertyName, $this->tables[$tableName]->columns);
    }

    /** @return list<string> */
    public function getDatabasePropertyNames(ClassReflection $classReflection): array
    {
        if (! $this->migrationsLoaded()) {
            $this->loadMigrations();
        }

        try {
            $model = ModelHelper::newInstanceWithoutConstructor($classReflection);
        } catch (ReflectionException) {
            return [];
        }

        $tableName = $model->getTable();

        $this->trackSchemaDependency($classReflection, $tableName);

        return array_keys($this->tables[$tableName]->columns ?? []);
    }

    public function getDatabaseProperty(ClassReflection $classReflection, string $propertyName): ModelProperty
    {
        try {
            $modelInstance = ModelHelper::newInstanceWithoutConstructor($classReflection);
        } catch (ReflectionException) {
            throw new ShouldNotHappenException();
        }

        $tableName = $modelInstance->getTable();

        $this->trackSchemaDependency($classReflection, $tableName);

        if (
            $propertyName === $modelInstance->getKeyName()
            && (! array_key_exists($tableName, $this->tables) || ! array_key_exists($propertyName, $this->tables[$tableName]->columns))
        ) {
            return new ModelProperty(
                $classReflection,
                $this->stringResolver->resolve($modelInstance->getKeyType()),
                $this->stringResolver->resolve($modelInstance->getKeyType()),
            );
        }

        $column = $this->tables[$tableName]->columns[$propertyName];

        if ($this->hasDate($modelInstance, $propertyName)) {
            $cast = $this->modelCastHelper->getCastForProperty($classReflection, $propertyName);

            $readableType = $cast !== null
                ? $this->modelCastHelper->getReadableType($cast, $this->stringResolver->resolve($column->readableType))
                : $this->modelCastHelper->getDateType();
            // Eloquent runs fromDateTime() on date columns before applying any cast,
            // so the cast's setter type does not apply to assignments.
            $writableType = TypeCombinator::union($this->modelCastHelper->getDateType(), new StringType());
        } else {
            $cast = $this->modelCastHelper->getCastForProperty($classReflection, $propertyName);

            if ($cast !== null) {
                $readableType = $this->modelCastHelper->getReadableType(
                    $cast,
                    $this->stringResolver->resolve($column->readableType),
                );
                $writableType = $this->modelCastHelper->getWriteableType(
                    $cast,
                    $this->stringResolver->resolve($column->writeableType),
                );
            } elseif (in_array($column->readableType, ['enum', 'set'], true)) {
                if ($column->options === null || count($column->options) < 1) {
                    $readableType = $writableType = new StringType();
                } else {
                    $readableType = $writableType = TypeCombinator::union(...array_map(
                        static fn ($option): ConstantStringType => new ConstantStringType($option),
                        $column->options,
                    ));
                }
            } else {
                $readableType = $this->stringResolver->resolve($column->readableType);
                $writableType = $this->stringResolver->resolve($column->writeableType);
            }
        }

        if ($column->nullable) {
            $readableType = TypeCombinator::addNull($readableType);
            $writableType = TypeCombinator::addNull($writableType);
        }

        return new ModelProperty(
            $classReflection,
            $readableType,
            $writableType,
        );
    }

    /**
     * The type of the value the database returns for a column, before the model casts it.
     * Null when the model has no such column.
     */
    public function getColumnType(ClassReflection $classReflection, string $columnName): Type|null
    {
        if (! $this->migrationsLoaded()) {
            $this->loadMigrations();
        }

        try {
            $modelInstance = ModelHelper::newInstanceWithoutConstructor($classReflection);
        } catch (ReflectionException) {
            return null;
        }

        $column = $this->tables[$modelInstance->getTable()]->columns[$columnName] ?? null;

        if ($column === null) {
            if ($columnName === $modelInstance->getKeyName()) {
                return $this->stringResolver->resolve($modelInstance->getKeyType());
            }

            // The type of an annotation includes the cast, so it only shows that the column exists.
            return ReflectionHelper::hasPropertyTag($classReflection, $columnName) ? new MixedType() : null;
        }

        return match ($column->readableType) {
            'bool' => new IntegerType(),
            'enum', 'set' => new StringType(),
            default => $this->stringResolver->resolve($column->readableType),
        };
    }

    /**
     * Determine if the model has a property accessor.
     *
     * @param bool $strictGenerics Requires the Attribute generics to be defined.
     */
    public function hasAccessor(ClassReflection $classReflection, string $propertyName, bool $strictGenerics = true): bool
    {
        if (! $classReflection->is(Model::class)) {
            return false;
        }

        $cacheKey = $classReflection->getCacheKey() . '-' . $propertyName . '-' . ($strictGenerics ? '1' : '0');

        if (array_key_exists($cacheKey, $this->accessorCache)) {
            return $this->accessorCache[$cacheKey];
        }

        return $this->accessorCache[$cacheKey] = $this->resolveHasAccessor($classReflection, $propertyName, $strictGenerics);
    }

    private function resolveHasAccessor(ClassReflection $classReflection, string $propertyName, bool $strictGenerics): bool
    {
        $camelCase = Str::camel($propertyName);

        if (! $classReflection->hasNativeMethod($camelCase)) {
            return $classReflection->hasNativeMethod('get' . Str::studly($propertyName) . 'Attribute');
        }

        $methodReflection = $classReflection->getNativeMethod($camelCase);

        if ($methodReflection->isPublic() || $methodReflection->isPrivate()) {
            return false;
        }

        $returnType = $methodReflection->getVariants()[0]->getReturnType();

        $this->attributeType ??= new ObjectType(Attribute::class);

        if (! $strictGenerics) {
            return $this->attributeType->isSuperTypeOf($returnType)->yes();
        }

        if ($returnType->getObjectClassReflections() === [] || ! $returnType->getObjectClassReflections()[0]->isGeneric()) {
            return false;
        }

        $this->genericAttributeType ??= new GenericObjectType(Attribute::class, [new MixedType(), new MixedType()]);

        return $this->genericAttributeType->isSuperTypeOf($returnType)->yes();
    }

    public function getAccessor(ClassReflection $classReflection, string $propertyName): ModelProperty
    {
        $camelCase = Str::camel($propertyName);

        if ($classReflection->hasNativeMethod($camelCase)) {
            $methodReflection = $classReflection->getNativeMethod($camelCase);

            if (! $methodReflection->isPublic() && ! $methodReflection->isPrivate()) {
                $returnType = $methodReflection->getVariants()[0]->getReturnType();

                $this->attributeType ??= new ObjectType(Attribute::class);

                if ($this->attributeType->isSuperTypeOf($returnType)->yes()) {
                    return new ModelProperty(
                        $classReflection,
                        $returnType->getTemplateType(Attribute::class, 'TGet'),
                        $returnType->getTemplateType(Attribute::class, 'TSet'),
                    );
                }
            }
        }

        $method = $classReflection->getNativeMethod('get' . Str::studly($propertyName) . 'Attribute');

        return new ModelProperty(
            $classReflection,
            $method->getVariants()[0]->getReturnType(),
            $method->getVariants()[0]->getReturnType(),
        );
    }

    private function migrationsLoaded(): bool
    {
        return $this->migrationsLoaded;
    }

    private function loadMigrations(): void
    {
        $this->migrationsLoaded = true;

        $migrationFiles = $this->migrationHelper->getMigrationFiles();
        $schemaFiles    = $this->squashedMigrationHelper->getSchemaFiles();

        $this->tables = $this->migrationCache->remember(
            $migrationFiles,
            $schemaFiles,
            function (): array {
                // First try to create tables from squashed migrations, if there are any
                // Then scan the normal migration files for further changes to tables.
                $tables = $this->squashedMigrationHelper->initializeTables();

                return $this->migrationHelper->initializeTables($tables);
            },
        );
    }

    /**
     * What the class declares depends on the columns of $tableName, or of every table when it is
     * null, which come from the migrations and the schema dumps. Each file depending on the class
     * is analysed again when they change. A column added with foreignIdFor() has the type of the
     * key it references, so the tables of these keys are tracked too.
     */
    public function trackSchemaDependency(ClassReflection $classReflection, string|null $tableName = null): void
    {
        if (! $this->migrationsLoaded()) {
            $this->loadMigrations();
        }

        $tableName ??= '';
        $references = array_keys($this->tables[$tableName]->references ?? []);

        foreach (array_unique([$tableName, ...$references]) as $table) {
            $this->declarationDependencyTracker->trackValueDependency(
                $classReflection,
                SchemaTableResultCacheValueExtension::class,
                SchemaTableResultCacheValueExtension::createKey((string) $table, $this->getMigrationPaths(), $this->getSchemaPaths()),
            );
        }
    }

    /**
     * What the class declares depends on the columns of the table of $model, see
     * trackSchemaDependency().
     */
    public function trackModelTableDependency(ClassReflection $classReflection, ClassReflection $model): void
    {
        if (! $model->is(Model::class) || $model->isAbstract()) {
            return;
        }

        try {
            $tableName = ModelHelper::newInstanceWithoutConstructor($model)->getTable();
        } catch (ReflectionException) {
            return;
        }

        $this->trackSchemaDependency($classReflection, $tableName);
    }

    /** @return list<string> */
    private function getMigrationPaths(): array
    {
        return $this->migrationPaths ??= $this->migrationHelper->getMigrationPaths();
    }

    /** @return list<string> */
    private function getSchemaPaths(): array
    {
        return $this->schemaPaths ??= $this->squashedMigrationHelper->getSchemaPaths();
    }

    private function hasDate(Model $modelInstance, string $propertyName): bool
    {
        $dates = $modelInstance->getDates();

        // In order to support SoftDeletes
        if (method_exists($modelInstance, 'getDeletedAtColumn')) {
            $dates[] = $modelInstance->getDeletedAtColumn();
        }

        return in_array($propertyName, $dates, true);
    }
}
