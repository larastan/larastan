<?php

declare(strict_types=1);

namespace Larastan\Larastan\Types\ModelProperty;

use Illuminate\Database\Eloquent\Model;
use Larastan\Larastan\Properties\ModelPropertyHelper;
use PHPStan\Analyser\NameScope;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\PhpDoc\TypeNodeResolver;
use PHPStan\PhpDoc\TypeNodeResolverExtension;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ErrorType;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;

use function count;
use function in_array;

/**
 * Ensures a 'model-property' type in PHPDoc is recognised to be of type ModelPropertyType.
 */
#[AutowiredService]
final readonly class ModelPropertyTypeNodeResolverExtension implements TypeNodeResolverExtension
{
    public function __construct(
        private TypeNodeResolver $baseResolver,
        #[AutowiredParameter(ref: '%checkModelProperties%')]
        private bool $active,
        private ModelPropertyHelper $modelPropertyHelper,
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    public function resolve(TypeNode $typeNode, NameScope $nameScope): Type|null
    {
        if (! $typeNode instanceof GenericTypeNode) {
            return null;
        }

        if ((string) $typeNode->type !== 'model-property') {
            return null;
        }

        if (! $this->active) {
            return new StringType();
        }

        if (count($typeNode->genericTypes) !== 1) {
            return new ErrorType();
        }

        $genericType = $this->baseResolver->resolve($typeNode->genericTypes[0], $nameScope);

        if ((new ObjectType(Model::class))->isSuperTypeOf($genericType)->no()) {
            return new ErrorType();
        }

        if ($genericType instanceof NeverType) {
            return new ErrorType();
        }

        // A file calling a method with such a parameter does not have to use the model itself, so the
        // columns the call is checked against are tracked on the class declaring the method. With a
        // template type the call site names the model, and the file depends on it through that.
        $className      = $nameScope->getClassName();
        $declaringClass = $className !== null && ! $genericType->hasTemplateOrLateResolvableType() && $this->reflectionProvider->hasClass($className)
            ? $this->reflectionProvider->getClass($className)
            : null;

        // Eloquent reads, compares and syncs the root attribute after a JSON path write.
        $allowsJsonPath = $className !== Model::class || ! in_array($nameScope->getFunctionName(), [
            'getAttribute',
            'isDirty',
            'isClean',
            'wasChanged',
            'syncOriginalAttribute',
            'syncOriginalAttributes',
        ], true);

        return new GenericModelPropertyType($genericType, $this->modelPropertyHelper, $declaringClass, $allowsJsonPath);
    }
}
