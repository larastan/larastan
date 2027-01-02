<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\BooleanOr\RepeatedOrEqualToInArrayRector;
use Rector\CodeQuality\Rector\Empty_\SimplifyEmptyCheckOnEmptyArrayRector;
use Rector\CodingStyle\Rector\Closure\ClosureDelegatingCallToFirstClassCallableRector;
use Rector\CodingStyle\Rector\FuncCall\FunctionFirstClassCallableRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ConstFetch\RemovePhpVersionIdCheckRector;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php74\Rector\If_\IfToNullCoalescingAssignRector;
use Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector;
use Rector\Php80\Rector\FuncCall\ClassOnObjectRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;
use Rector\PHPUnit\CodeQuality\Rector\Class_\NarrowUnusedSetUpDefinedPropertyRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertSameTrueFalseToAssertTrueFalseRector;
use Rector\Privatization\Rector\Class_\FinalizeTestCaseClassRector;
use Rector\Privatization\Rector\ClassMethod\PrivatizeFinalClassMethodRector;
use Rector\Privatization\Rector\MethodCall\PrivatizeLocalGetterToPropertyRector;
use Rector\Privatization\Rector\Property\PrivatizeFinalClassPropertyRector;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\Closure\ClosureReturnTypeRector;
use Rector\TypeDeclaration\Rector\FunctionLike\AddClosureParamTypeForArrayReduceRector;
use Rector\TypeDeclarationDocblocks\Rector\Property\MergePhpstanDocTagIntoNativeRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withRules([
        AddArrowFunctionReturnTypeRector::class,
        AddClosureParamTypeForArrayReduceRector::class,
        ArrayToFirstClassCallableRector::class,
        AssertSameTrueFalseToAssertTrueFalseRector::class,
        ClassOnObjectRector::class,
        ClassPropertyAssignToConstructorPromotionRector::class,
        ClosureDelegatingCallToFirstClassCallableRector::class,
        ClosureReturnTypeRector::class,
        FinalizeTestCaseClassRector::class,
        FunctionFirstClassCallableRector::class,
        IfToNullCoalescingAssignRector::class,
        MergePhpstanDocTagIntoNativeRector::class,
        NarrowUnusedSetUpDefinedPropertyRector::class,
        PrivatizeFinalClassMethodRector::class,
        PrivatizeFinalClassPropertyRector::class,
        PrivatizeLocalGetterToPropertyRector::class,
        ReadOnlyClassRector::class,
        ReadOnlyPropertyRector::class,
        RemovePhpVersionIdCheckRector::class,
        RepeatedOrEqualToInArrayRector::class,
        SimplifyEmptyCheckOnEmptyArrayRector::class,
        StringClassNameToClassConstantRector::class,
    ])
    ->withSkip([
        // analysed code, inference tests depend on its exact form
        __DIR__ . '/tests/*/data/*',
        __DIR__ . '/tests/application',
        __DIR__ . '/tests/bootstrap.php',
        __DIR__ . '/tests/enum-definition.php',
    ])
    ->withSkip([
        FinalizeTestCaseClassRector::class => [
            // extended by other integration tests
            __DIR__ . '/tests/Integration/IntegrationTest.php',
        ],
        StringClassNameToClassConstantRector::class => [
            // class names in expected error messages
            __DIR__ . '/tests',
            __DIR__ . '/src/Rules/Queue',

            // attributes missing in Laravel 11
            __DIR__ . '/src/Methods/BuilderHelper.php',
            __DIR__ . '/src/Rules/NoImplicitQueryBuilderCallRule.php',
            __DIR__ . '/src/Rules/NoPublicModelScopeAndAccessorRule.php',

            // compares code strings with a leading backslash
            __DIR__ . '/src/Properties/SchemaAggregator.php',
        ],
    ]);
