<?php

declare(strict_types=1);

namespace Larastan\Larastan\Rules;

use Larastan\Larastan\Collectors\UsedRouteNameCollector;
use Larastan\Larastan\Collectors\UsedRouteNameViewCollector;
use Larastan\Larastan\Support\RouteNameResultCacheValueExtension;
use Larastan\Larastan\Support\ViewFileHelper;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\DependencyInjection\Conditional;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleError;
use PHPStan\Rules\RuleErrorBuilder;

use function array_column;
use function array_filter;
use function in_array;

/** @implements Rule<CollectedDataNode> */
#[Conditional(attribute: new AutowiredService(), if: '%checkUndefinedRouteNames%')]
final readonly class NoUndefinedRouteNamesRule implements Rule
{
    public function __construct(
        private UsedRouteNameViewCollector $usedRouteNameViewCollector,
        private ViewFileHelper $viewFileHelper,
        private RouteNameResultCacheValueExtension $routeNameExtension,
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    /** @return RuleError[] */
    public function processNode(Node $node, Scope $scope): array
    {
        // the rule reads the views, so the result cache can reuse its errors only while they stay the same
        $this->viewFileHelper->trackRootViewDirectories($scope);

        $errors = [];

        foreach ([$node->get(UsedRouteNameCollector::class), $this->usedRouteNameViewCollector->getUsedRouteNames()] as $usedRouteNames) {
            foreach ($usedRouteNames as $file => $names) {
                // Route::has('login') ? route('login') : null
                $checkedNames = array_column(array_filter($names, static fn (array $used): bool => $used[1] === null), 0);

                foreach ($names as [$name, $line, $trait]) {
                    if ($line === null || in_array($name, $checkedNames, true)) {
                        continue;
                    }

                    // the same goes for the routes, which can be registered anywhere
                    $scope->trackValueDependency(RouteNameResultCacheValueExtension::class, $name);

                    if ($this->routeNameExtension->isDefined($name)) {
                        continue;
                    }

                    // the collected data belongs to the class using the trait
                    $traitFile = $trait === null ? null : $this->reflectionProvider->getClass($trait)->getFileName();

                    $errors[($traitFile ?? $file) . ':' . $line . ':' . $name] = RuleErrorBuilder::message('Route "' . $name . '" is not defined.')
                        ->file($traitFile ?? $file)
                        ->line($line)
                        ->identifier('larastan.route.undefinedName')
                        ->build();
                }
            }
        }

        return $errors;
    }
}
