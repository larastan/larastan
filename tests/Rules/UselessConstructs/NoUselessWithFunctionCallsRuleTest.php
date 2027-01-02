<?php

declare(strict_types=1);

namespace Rules\UselessConstructs;

use Larastan\Larastan\Rules\UselessConstructs\NoUselessWithFunctionCallsRule;
use Larastan\Larastan\Support\CallArgumentsHelper;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoUselessWithFunctionCallsRule> */
final class NoUselessWithFunctionCallsRuleTest extends RuleTestCase
{
    public function testNoFalsePositives(): void
    {
        $this->analyse(
            [
                __DIR__ . '/data/CorrectWithFunctionCall.php',
            ],
            [],
        );
    }

    public function testUselessWithCalls(): void
    {
        $this->analyse(
            [
                __DIR__ . '/data/UselessWithFunctionCall.php',
            ],
            [
                ["Calling the helper function 'with()' with only one argument simply returns the value itself. If you want to chain methods on a construct, use '(new ClassName())->foo()' instead", 11],
                ["Calling the helper function 'with()' without a callable as the second argument simply returns the value without doing anything", 16],
                ["Calling the helper function 'with()' without a callable as the second argument simply returns the value without doing anything", 21],
            ],
        );
    }

    public function testFix(): void
    {
        $this->fix(__DIR__ . '/data/UselessWithFunctionCall.php', __DIR__ . '/data/UselessWithFunctionCallFixed.php');
    }

    protected function getRule(): NoUselessWithFunctionCallsRule
    {
        return new NoUselessWithFunctionCallsRule(new CallArgumentsHelper($this->createReflectionProvider()));
    }
}
