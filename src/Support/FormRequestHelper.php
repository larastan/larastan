<?php

declare(strict_types=1);

namespace Larastan\Larastan\Support;

use Illuminate\Foundation\Http\FormRequest;
use Larastan\Larastan\Internal\RecursionGuard;
use Larastan\Larastan\Support\Validation\DataView;
use Larastan\Larastan\Support\Validation\RuleParser;
use Larastan\Larastan\Support\Validation\RuleTree;
use Larastan\Larastan\Support\Validation\RuleTypes;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;
use PHPStan\Analyser\DeclarationDependencyTracker;
use PHPStan\Analyser\NodeScopeResolver;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\Analyser\Scope;
use PHPStan\Analyser\ScopeContext;
use PHPStan\Analyser\ScopeFactory;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Parser\Parser;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeUtils;

use function array_diff_key;
use function array_filter;
use function array_flip;
use function array_key_exists;
use function array_keys;
use function array_map;
use function array_pop;
use function array_slice;
use function array_values;
use function count;
use function in_array;
use function is_string;
use function str_starts_with;
use function strtolower;

/** @internal */
#[AutowiredService]
final class FormRequestHelper
{
    /** Hooks Laravel calls on a form request before its data is validated. */
    public const BEFORE_VALIDATION = [
        'authorize',
        'prepareForValidation',
        'rules',
        'validationData',
        'messages',
        'attributes',
        'withValidator',
        'after',
        'isPrecognitive',
        'filterPrecognitiveRules',
    ];

    /** What Laravel's own FormRequest methods are for, once validation has passed. */
    private const AFTER_VALIDATION = ['passedvalidation', 'validated', 'safe'];

    /** @var array<string, array{Type, Type}|null> */
    private array $shapes = [];

    /** @var array<string, array<string, true>> Methods reachable from pre-validation hooks, by request class. */
    private array $beforeValidation = [];

    public function __construct(
        #[AutowiredParameter(ref: '@currentPhpVersionRichParser')]
        private Parser $parser,
        private ScopeFactory $scopeFactory,
        private NodeScopeResolver $nodeScopeResolver,
        private DeclarationDependencyTracker $declarationDependencyTracker,
    ) {
    }

    /**
     * The form request classes of a type that is certain to be a form request.
     *
     * @return list<ClassReflection>
     */
    public function requests(Type $type): array
    {
        if (! (new ObjectType(FormRequest::class))->isSuperTypeOf($type)->yes()) {
            return [];
        }

        return array_values(array_filter(
            $type->getObjectClassReflections(),
            static fn (ClassReflection $class): bool => $class->is(FormRequest::class),
        ));
    }

    /** Whether the request is the one being validated, inside a method that runs before validation finished. */
    public function isBeforeValidation(Type $request, Scope $scope): bool
    {
        $method = strtolower((string) $scope->getFunctionName());

        if (TypeUtils::findThisType($request) === null || in_array($method, self::AFTER_VALIDATION, true)) {
            return false;
        }

        if (self::isBeforeValidationHook($method)) {
            return true;
        }

        $class = $scope->getClassReflection();

        if ($class === null || ! $class->is(FormRequest::class)) {
            return false;
        }

        $methods = $this->beforeValidation[$class->getName()] ??= $this->beforeValidationMethods($class);

        return isset($methods[$method]);
    }

    private static function isBeforeValidationHook(string $method): bool
    {
        // Besides the hooks, everything Laravel's FormRequest declares itself runs before, or instead of, a successful validation.
        return in_array($method, array_map(strtolower(...), [...self::BEFORE_VALIDATION, 'validator']), true)
            || (new ObjectType(FormRequest::class))->getClassReflection()?->hasNativeMethod($method) === true;
    }

    /**
     * A helper reached from a hook cannot assume validation succeeded, even if a controller also calls it.
     *
     * @return array<string, true>
     */
    private function beforeValidationMethods(ClassReflection $class): array
    {
        $methods = $this->requestMethods($class);
        $pending = array_filter(array_keys($methods), self::isBeforeValidationHook(...));
        $seen    = [];

        while (($name = array_pop($pending)) !== null) {
            if (isset($seen[$name]) || ! isset($methods[$name]) || in_array($name, self::AFTER_VALIDATION, true)) {
                continue;
            }

            $seen[$name] = true;

            foreach (self::callsOnThis($methods[$name]) as $called) {
                $pending[] = $called;
            }
        }

        return $seen;
    }

    /** @return array<string, ClassMethod> Application methods, with overrides taking precedence. */
    private function requestMethods(ClassReflection $class): array
    {
        $methods = [];

        foreach ([$class, ...$class->getParents()] as $parent) {
            if ($parent->getName() === FormRequest::class) {
                break;
            }

            foreach ([$parent, ...$parent->getTraits()] as $owner) {
                $file = $owner->getFileName();

                if ($file === null) {
                    continue;
                }

                $this->declarationDependencyTracker->trackFileDependency($class, $file);

                foreach ($this->declaration($owner, $file)?->getMethods() ?? [] as $method) {
                    $methods[$method->name->toLowerString()] ??= $method;
                }
            }
        }

        return $methods;
    }

    /** @return list<string> */
    private static function callsOnThis(ClassMethod $method): array
    {
        $visitor = new class extends NodeVisitorAbstract {
            /** @var list<string> */
            public array $calls = [];

            /** @var array<string, true> */
            private array $receivers = ['this' => true];

            private function isReceiver(Node $node): bool
            {
                return $node instanceof Variable && is_string($node->name) && isset($this->receivers[$node->name]);
            }

            public function enterNode(Node $node): int|null
            {
                // Validation callbacks share $this, but nested classes and functions do not.
                if ($node instanceof ClassLike || $node instanceof Node\Stmt\Function_) {
                    return NodeVisitor::DONT_TRAVERSE_CHILDREN;
                }

                if ($node instanceof Assign && $node->var instanceof Variable && is_string($node->var->name) && $this->isReceiver($node->expr)) {
                    $this->receivers[$node->var->name] = true;
                }

                // Validation callbacks may be first-class callables or [$this, 'checkInput'].
                if (($node instanceof MethodCall || $node instanceof NullsafeMethodCall) && $this->isReceiver($node->var) && $node->name instanceof Identifier) {
                    $this->calls[] = $node->name->toLowerString();
                } elseif (
                    $node instanceof Array_ && count($node->items) === 2
                    && $node->items[0]->key === null && $node->items[1]->key === null
                    && $this->isReceiver($node->items[0]->value) && $node->items[1]->value instanceof String_
                ) {
                    $this->calls[] = strtolower($node->items[1]->value->value);
                }

                return null;
            }
        };

        (new NodeTraverser($visitor))->traverse($method->stmts ?? []);

        return $visitor->calls;
    }

    private function declaration(ClassReflection $owner, string $file): ClassLike|null
    {
        $declaration = (new NodeFinder())->findFirst(
            $this->parser->parseFile($file),
            // Anonymous classes have no namespaced name.
            static fn (Node $node): bool => $node instanceof ClassLike && isset($node->namespacedName) && $node->namespacedName->toString() === $owner->getName(),
        );

        return $declaration instanceof ClassLike ? $declaration : null;
    }

    /** Whether the class uses Laravel's own implementation of a method. */
    public function inherits(ClassReflection $class, string $method): bool
    {
        return $class->hasMethod($method)
            && str_starts_with($class->getMethod($method, new OutOfClassScope())->getDeclaringClass()->getName(), 'Illuminate\\');
    }

    /** @return array{Type, Type}|null The array shapes of the validated data and of the input once it passed validation. */
    public function shapes(ClassReflection $request): array|null
    {
        if (! $request->hasNativeMethod('rules')) {
            return null;
        }

        $declaringClass = $request->getNativeMethod('rules')->getDeclaringClass();
        $name           = $declaringClass->getName();

        if (! array_key_exists($name, $this->shapes)) {
            // The rules may read the request they belong to.
            $this->shapes[$name] = RecursionGuard::run(self::class . $name, fn (): array|null => $this->analyse($declaringClass));
        }

        return $this->shapes[$name];
    }

    /** @return array{Type, Type}|null */
    private function analyse(ClassReflection $class): array|null
    {
        $returns = [];

        // Only the method is walked, as part of the class even when a trait declares it: PHPStan's own walk
        // skips traits outside the analysed paths, and inside a trait it forgets the value of __NAMESPACE__.
        foreach ([$class, ...array_values($class->getTraits(true))] as $owner) {
            $file   = $owner->getFileName();
            $method = $file === null ? null : $this->declaration($owner, $file)?->getMethod('rules');

            if ($file === null || $method === null) {
                continue;
            }

            // The shapes come from the method's body, which PHPStan does not count as part of what the class declares.
            $this->declarationDependencyTracker->trackFileDependency($class, $file);

            $scope     = $this->scopeFactory->create(ScopeContext::create($file));
            $namespace = $owner->getNativeReflection()->getNamespaceName();

            $this->nodeScopeResolver->processNodes(
                [$method],
                ($namespace === '' ? $scope : $scope->enterNamespace($namespace))->enterClass($class),
                static function (Node $node, Scope $scope) use ($class, &$returns): void {
                    if (
                        ! $node instanceof Return_
                        || $node->expr === null
                        || $scope->isInAnonymousFunction()
                        || $scope->getFunctionName() !== 'rules'
                        || $scope->getClassReflection()?->getName() !== $class->getName()
                    ) {
                        return;
                    }

                    $returns = [...$returns, ...RuleParser::returns($node->expr, $scope)];
                },
            );

            break;
        }

        if ($returns === []) {
            return null;
        }

        [$fields, $open] = $returns[0];

        foreach (array_slice($returns, 1) as [$other, $otherOpen]) {
            // A field only some return statements have rules for may or may not be validated, like its children.
            $partial = array_diff_key($fields, $other) + array_diff_key($other, $fields);
            $roots   = array_flip(array_map(static fn (string $name): string => RuleParser::segments($name)[0], array_keys($partial)));
            $open    = $open || $otherOpen || $partial !== [];

            foreach ($fields as $name => $readings) {
                if (isset($roots[RuleParser::segments($name)[0]])) {
                    unset($fields[$name]);
                } elseif ($readings !== null) {
                    $fields[$name] = $other[$name] === null ? null : [...$readings, ...$other[$name]];
                }
            }
        }

        $summaries = [];

        foreach ($fields as $name => $readings) {
            $field = RuleTypes::field($readings);

            if ($field === null) {
                $summaries = [];
                $open      = true;

                break;
            }

            $summaries[$name] = $field;
        }

        $tree = new RuleTree($summaries);

        return [$tree->shape(DataView::Validated, $open), $tree->shape(DataView::Input, true)];
    }
}
