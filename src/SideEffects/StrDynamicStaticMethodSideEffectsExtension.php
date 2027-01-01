<?php

declare(strict_types=1);

namespace Larastan\Larastan\SideEffects;

use Illuminate\Support\Str;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\SideEffects;
use PHPStan\TrinaryLogic;
use PHPStan\Type\DynamicStaticMethodSideEffectsExtension;
use PHPStan\Type\TypeUtils;

use function array_key_exists;

/**
 * Describes the calls to Str methods that only compute a value from their arguments.
 *
 * @internal
 */
#[AutowiredService]
final class StrDynamicStaticMethodSideEffectsExtension implements DynamicStaticMethodSideEffectsExtension
{
    /** The methods and the effects of the PHP functions they call. PHPStan allows pure functions to set preg_last_error(). */
    private const EFFECTS = [
        'after'      => [],
        'before'     => [],
        'contains'   => [],
        'endsWith'   => [],
        'isMatch'    => [SideEffects::WRITES_GLOBAL_ERROR_PREG],
        'length'     => [],
        'lower'      => [],
        'match'      => [SideEffects::WRITES_GLOBAL_ERROR_PREG],
        'squish'     => [SideEffects::WRITES_GLOBAL_ERROR_PREG],
        'startsWith' => [],
        'substr'     => [],
        'take'       => [],
        'trim'       => [SideEffects::WRITES_GLOBAL_ERROR_PREG],
        'upper'      => [],
    ];

    public function getClass(): string
    {
        return Str::class;
    }

    public function isStaticMethodSupported(ExtendedMethodReflection $methodReflection): bool
    {
        return array_key_exists($methodReflection->getName(), self::EFFECTS);
    }

    public function getSideEffectsFromStaticMethodCall(
        ExtendedMethodReflection $methodReflection,
        StaticCall $methodCall,
        Scope $scope,
    ): SideEffects|null {
        if (! $this->isCalledOnStr($methodCall, $scope)) {
            return null;
        }

        foreach ($methodCall->getArgs() as $arg) {
            if ($arg->unpack || $this->mayRunCode($arg, $scope)) {
                return null;
            }
        }

        $name = $methodReflection->getName();

        if ($this->readsInternalEncoding($name, $methodCall, $scope)) {
            return null;
        }

        return SideEffects::create(self::EFFECTS[$name], TrinaryLogic::createNo());
    }

    /**
     * A subclass may override a method that Str calls through static::, such as substr() in take(), and parent::
     * keeps the subclass. The reflection resolves the global Str alias.
     */
    private function isCalledOnStr(StaticCall $methodCall, Scope $scope): bool
    {
        if (! $methodCall->class instanceof Name || $methodCall->class->toLowerString() === 'parent') {
            return false;
        }

        foreach ($scope->resolveTypeByName($methodCall->class)->getObjectClassReflections() as $classReflection) {
            if ($classReflection->getName() === Str::class) {
                return true;
            }
        }

        return false;
    }

    /** Iterating a Traversable can consume a generator, and converting an object to a string calls __toString(). */
    private function mayRunCode(Arg $arg, Scope $scope): bool
    {
        foreach (TypeUtils::flattenTypes($scope->getType($arg->value)) as $type) {
            if (! $type->isObject()->no()) {
                return true;
            }

            if (! $type->isArray()->no() && ! $type->getIterableValueType()->isObject()->no()) {
                return true;
            }
        }

        return false;
    }

    /** The mbstring functions depend on mb_internal_encoding() unless they are given an encoding. */
    private function readsInternalEncoding(string $name, StaticCall $methodCall, Scope $scope): bool
    {
        if ($name === 'contains') {
            $ignoreCase = $methodCall->getArg('ignoreCase', 2);

            return $ignoreCase !== null && ! $scope->getType($ignoreCase->value)->isFalse()->yes();
        }

        if ($name === 'length') {
            $encoding = $methodCall->getArg('encoding', 1);

            return $encoding === null || ! $scope->getType($encoding->value)->isNull()->no();
        }

        if ($name === 'substr') {
            $encoding = $methodCall->getArg('encoding', 3);

            return $encoding !== null && ! $scope->getType($encoding->value)->isNull()->no();
        }

        return false;
    }
}
