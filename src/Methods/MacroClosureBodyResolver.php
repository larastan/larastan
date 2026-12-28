<?php

declare(strict_types=1);

namespace Larastan\Larastan\Methods;

use Closure;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PHPStan\Analyser\ScopeContext;
use PHPStan\Analyser\ScopeFactory;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Parser\Parser;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ClosureType;
use ReflectionFunction;
use Throwable;

use function array_filter;
use function array_key_exists;
use function array_values;
use function count;
use function is_file;

/**
 * PROTOTYPE: infers the type of a macro or relation resolver closure from its body.
 *
 * Locates the closure's AST node through native reflection, then asks a scope
 * for the closure's type: one bound to the macroable class for a macro, the one
 * the closure was defined in for a relation resolver.
 */
#[AutowiredService]
final class MacroClosureBodyResolver
{
    /** @var array<string, ClosureType|null> */
    private array $cache = [];

    /** @var array<string, true> */
    private array $inProgress = [];

    public function __construct(
        private readonly ScopeFactory $scopeFactory,
        #[AutowiredParameter(ref: '@cachedRichParser')]
        private readonly Parser $parser,
        private readonly ReflectionProvider $reflectionProvider,
    ) {
    }

    public function resolve(Closure $closure, ClassReflection $classReflection, string $methodName): ClosureType|null
    {
        return $this->resolveOnce(
            $classReflection->getCacheKey() . '::' . $methodName,
            fn (): ClosureType|null => $this->doResolve($closure, $classReflection, null),
        );
    }

    /** Unlike a macro, a relation resolver is not bound to the model: Laravel only passes the model to it. */
    public function resolveRelation(Closure $closure, ClassReflection $modelReflection, string $relationName): ClosureType|null
    {
        return $this->resolveOnce(
            'relation:' . $modelReflection->getCacheKey() . '::' . $relationName,
            function () use ($closure, $modelReflection): ClosureType|null {
                $scopeClass = (new ReflectionFunction($closure))->getClosureScopeClass()?->getName();

                return $this->doResolve(
                    $closure,
                    $scopeClass !== null && $this->reflectionProvider->hasClass($scopeClass) ? $this->reflectionProvider->getClass($scopeClass) : null,
                    $modelReflection->getName(),
                );
            },
        );
    }

    /** @param callable(): (ClosureType|null) $resolve */
    private function resolveOnce(string $key, callable $resolve): ClosureType|null
    {
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        // A body that calls this macro or relation (or a cycle of them) re-enters here.
        if (array_key_exists($key, $this->inProgress)) {
            return null;
        }

        $this->inProgress[$key] = true;

        try {
            $type = $resolve();
        } catch (Throwable) {
            $type = null;
        } finally {
            unset($this->inProgress[$key]);
        }

        return $this->cache[$key] = $type;
    }

    private function doResolve(Closure $closure, ClassReflection|null $scopeClass, string|null $firstParameterClass): ClosureType|null
    {
        $reflection = new ReflectionFunction($closure);
        $file       = $reflection->getFileName();
        $startLine  = $reflection->getStartLine();
        $endLine    = $reflection->getEndLine();

        if ($file === false || $startLine === false || $endLine === false || ! is_file($file)) {
            return null;
        }

        $candidates = (new NodeFinder())->find(
            $this->parser->parseFile($file),
            static fn (Node $node): bool => ($node instanceof Node\Expr\Closure || $node instanceof Node\Expr\ArrowFunction)
                && $node->getStartLine() === $startLine
                && $node->getEndLine() === $endLine,
        );

        // A one-line closure shares its lines with the closures nested in it; keep the outermost.
        $candidates = array_values(array_filter($candidates, static function (Node $node) use ($candidates): bool {
            foreach ($candidates as $other) {
                if ($other !== $node && $other->getStartFilePos() <= $node->getStartFilePos() && $other->getEndFilePos() >= $node->getEndFilePos()) {
                    return false;
                }
            }

            return true;
        }));

        // Zero: first-class callable or generated code. Several: ambiguous.
        if (count($candidates) !== 1 || ! ($candidates[0] instanceof Node\Expr\Closure || $candidates[0] instanceof Node\Expr\ArrowFunction)) {
            return null;
        }

        $node = $candidates[0];

        if ($firstParameterClass !== null && isset($node->params[0]) && $node->params[0]->type === null) {
            // The parsed file is shared, so the type goes on a copy.
            $node                  = clone $node;
            $node->params[0]       = clone $node->params[0];
            $node->params[0]->type = new Node\Name\FullyQualified($firstParameterClass);
        }

        $scope = $this->scopeFactory->create(ScopeContext::create($file));

        if ($scopeClass !== null) {
            $scope = $scope->enterClass($scopeClass);
        }

        $type = $scope->getType($node);

        return $type instanceof ClosureType ? $type : null;
    }
}
