<?php

declare(strict_types=1);

namespace Larastan\Larastan\Collectors;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Uri;
use Larastan\Larastan\Support\CallArgumentsHelper;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\DependencyInjection\Conditional;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;

use function count;
use function in_array;

/** @implements Collector<Node\Expr\CallLike, array{string, int|null, string|null}> */
#[Conditional(attribute: new AutowiredService(), if: '%checkUndefinedRouteNames%')]
final readonly class UsedRouteNameCollector implements Collector
{
    public function __construct(private ReflectionProvider $reflectionProvider, private CallArgumentsHelper $callArgumentsHelper)
    {
    }

    public function getNodeType(): string
    {
        return Node\Expr\CallLike::class;
    }

    /** @return array{string, int|null, string|null}|null The route name, the line and the trait the call is in. Without a line for Route::has(). */
    public function processNode(Node $node, Scope $scope): array|null
    {
        if ($node instanceof Node\Expr\FuncCall && $node->name instanceof Node\Name) {
            if (! in_array($this->reflectionProvider->resolveFunctionName($node->name, $scope), ['route', 'to_route'], true)) {
                return null;
            }

            $args = $this->callArgumentsHelper->ofFunctionCall($node, $scope);
        } elseif (($node instanceof Node\Expr\MethodCall || $node instanceof Node\Expr\StaticCall) && $this->isRouteMethod($node, $scope)) {
            $args = $this->callArgumentsHelper->ofMethodCall($node, $scope);
        } else {
            return null;
        }

        if (! isset($args[0])) {
            return null;
        }

        $type      = $scope->getType($args[0]->value);
        $enumCases = $type->getEnumCases();

        if (count($enumCases) === 1) {
            $type = $enumCases[0]->getBackingValueType() ?? $type;
        }

        $names = $type->getConstantStrings();

        if (count($names) !== 1) {
            return null;
        }

        $isCheck = $node->name instanceof Node\Identifier && $node->name->name === 'has';

        return [$names[0]->getValue(), $isCheck ? null : $node->getStartLine(), $scope->getTraitReflection()?->getName()];
    }

    private function isRouteMethod(Node\Expr\MethodCall|Node\Expr\StaticCall $call, Scope $scope): bool
    {
        if (! $call->name instanceof Node\Identifier || ($call instanceof Node\Expr\StaticCall && ! $call->class instanceof Node\Name)) {
            return false;
        }

        $classes = match ($call->name->name) {
            'route', 'signedRoute', 'temporarySignedRoute' => [UrlGenerator::class, URL::class, Uri::class, Redirector::class, Redirect::class],
            'redirectToRoute' => [ResponseFactory::class, Response::class],
            'has' => [Router::class, Route::class],
            default => [],
        };

        if ($classes === []) {
            return false;
        }

        $calledOn = $call instanceof Node\Expr\MethodCall ? $scope->getType($call->var) : $scope->resolveTypeByName($call->class);

        foreach ($classes as $class) {
            if ((new ObjectType($class))->isSuperTypeOf($calledOn)->yes()) {
                return true;
            }
        }

        return false;
    }
}
