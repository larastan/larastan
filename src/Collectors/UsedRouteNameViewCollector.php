<?php

declare(strict_types=1);

namespace Larastan\Larastan\Collectors;

use Larastan\Larastan\Support\ViewFileHelper;
use Larastan\Larastan\Support\ViewParser;
use PhpParser\Node;
use PHPStan\DependencyInjection\AutowiredService;

use function preg_match_all;
use function substr;
use function substr_count;

use const PREG_OFFSET_CAPTURE;
use const PREG_SET_ORDER;

#[AutowiredService]
final readonly class UsedRouteNameViewCollector
{
    /** Leaves out Blade comments, request()->route('parameter') and names with variables. */
    private const ROUTE_NAME_REGEX = <<<'REGEXP'
    /
        \{\{--.*?--\}\}(*SKIP)(*FAIL)
        |
        (?<![\w$>:.])
        (?P<function>route|Route::has)
        \(\s*
        (?P<quote>['"])
        (?P<name>[^'"\\$]+)
        (?P=quote)
        \s*[),]
    /sx
    REGEXP;

    public function __construct(private ViewParser $viewParser, private ViewFileHelper $viewFileHelper)
    {
    }

    /** @return array<string, array{string, int|null, null}[]> The route names and their lines. Without a line for Route::has(). */
    public function getUsedRouteNames(): array
    {
        $routeNames = [];

        foreach ($this->viewFileHelper->getRootViewFilePaths() as $viewFile) {
            $routeNames[$viewFile] = $this->processNodes($this->viewParser->getNodes($viewFile));
        }

        return $routeNames;
    }

    /**
     * @param Node\Stmt[] $nodes
     *
     * @return array{string, int|null, null}[]
     */
    private function processNodes(array $nodes): array
    {
        $routeNames = [];

        foreach ($nodes as $node) {
            if (! $node instanceof Node\Stmt\InlineHTML) {
                continue;
            }

            preg_match_all(self::ROUTE_NAME_REGEX, $node->value, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

            foreach ($matches as $match) {
                $line = $node->getStartLine() + substr_count(substr($node->value, 0, $match[0][1]), "\n");

                $routeNames[] = [$match['name'][0], $match['function'][0] === 'route' ? $line : null, null];
            }
        }

        return $routeNames;
    }
}
