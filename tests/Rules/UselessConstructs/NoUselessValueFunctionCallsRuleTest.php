<?php

declare(strict_types=1);

namespace Rules\UselessConstructs;

use Larastan\Larastan\Rules\UselessConstructs\NoUselessValueFunctionCallsRule;
use Larastan\Larastan\Support\CallArgumentsHelper;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoUselessValueFunctionCallsRule> */
final class NoUselessValueFunctionCallsRuleTest extends RuleTestCase
{
    public function testNoFalsePositives(): void
    {
        $this->analyse(
            [
                __DIR__ . '/data/CorrectValueFunctionCall.php',
            ],
            [],
        );
    }

    public function testUselessWithCalls(): void
    {
        $this->analyse(
            [
                __DIR__ . '/data/UselessValueFunctionCall.php',
            ],
            [
                ["Calling the helper function 'value()' without a closure as the first argument simply returns the first argument without doing anything", 11],
                ["Calling the helper function 'value()' without a closure as the first argument simply returns the first argument without doing anything", 16],
            ],
        );
    }

    public function testFix(): void
    {
        $this->fix(__DIR__ . '/data/UselessValueFunctionCall.php', __DIR__ . '/data/UselessValueFunctionCallFixed.php');
    }

    protected function getRule(): NoUselessValueFunctionCallsRule
    {
        return new NoUselessValueFunctionCallsRule(new CallArgumentsHelper($this->createReflectionProvider()));
    }
}
