<?php

declare(strict_types=1);

namespace Larastan\Larastan\Collectors;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Redirector;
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

/** @implements Collector<Node\Expr\CallLike, array{string, int, string|null}> */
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

    /** @return array{string, int, string|null}|null The route name, the line and the trait the call is in. */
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

        if (! isset($args[0]) || $this->isGuarded($args[0]->value, $scope)) {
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

        return [$names[0]->getValue(), $node->getStartLine(), $scope->getTraitReflection()?->getName()];
    }

    /** Whether the call only runs when Route::has() returned true for the same name. */
    private function isGuarded(Node\Expr $name, Scope $scope): bool
    {
        $check = new Node\Expr\StaticCall(new Node\Name\FullyQualified(Route::class), 'has', [new Node\Arg($name)]);

        // closures do not know the checks around them
        for ($current = $scope; $current !== null; $current = $current->getParentScope()) {
            if ($current->getType($check)->isTrue()->yes()) {
                return true;
            }
        }

        return false;
    }

    private function isRouteMethod(Node\Expr\MethodCall|Node\Expr\StaticCall $call, Scope $scope): bool
    {
        if (! $call->name instanceof Node\Identifier || ($call instanceof Node\Expr\StaticCall && ! $call->class instanceof Node\Name)) {
            return false;
        }

        $classes = match ($call->name->name) {
            'route', 'signedRoute', 'temporarySignedRoute' => [UrlGenerator::class, URL::class, Uri::class, Redirector::class, Redirect::class],
            'redirectToRoute' => [ResponseFactory::class, Response::class],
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
