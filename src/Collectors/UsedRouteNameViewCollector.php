<?php

declare(strict_types=1);

namespace Larastan\Larastan\Collectors;

use Larastan\Larastan\Support\ViewFileHelper;
use Larastan\Larastan\Support\ViewParser;
use PhpParser\Node;
use PHPStan\DependencyInjection\AutowiredService;

use function array_key_last;
use function array_merge;
use function array_pop;
use function in_array;
use function preg_match_all;
use function substr;
use function substr_count;

use const PREG_OFFSET_CAPTURE;
use const PREG_SET_ORDER;
use const PREG_UNMATCHED_AS_NULL;

#[AutowiredService]
final readonly class UsedRouteNameViewCollector
{
    /** Leaves out Blade comments, request()->route('parameter') and names with variables. */
    private const ROUTE_NAME_REGEX = <<<'REGEXP'
    /
        \{\{--.*?--\}\}(*SKIP)(*FAIL)
        |
        (?P<open>(?<![\w@])@(?:if|hasSection|sectionMissing)\b|\{\{|\{!!)
        |
        (?P<close>(?<![\w@])@endif\b|\}\}|!!\})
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

    /** @return array<string, array{string, int, null}[]> The route names and their lines. */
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
     * @return array{string, int, null}[]
     */
    private function processNodes(array $nodes): array
    {
        $routeNames = [];

        // the open @if and {{ }} blocks, with the names that are checked with Route::has() in them
        $blocks = [];

        foreach ($nodes as $node) {
            if (! $node instanceof Node\Stmt\InlineHTML) {
                continue;
            }

            preg_match_all(self::ROUTE_NAME_REGEX, $node->value, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);

            foreach ($matches as $match) {
                if ($match['open'][0] !== null) {
                    $blocks[] = [];

                    continue;
                }

                if ($match['close'][0] !== null) {
                    array_pop($blocks);

                    continue;
                }

                $name = (string) $match['name'][0];

                if ($match['function'][0] === 'Route::has') {
                    if ($blocks !== []) {
                        $blocks[array_key_last($blocks)][] = $name;
                    }

                    continue;
                }

                if (in_array($name, array_merge(...$blocks), true)) {
                    continue;
                }

                $line = $node->getStartLine() + substr_count(substr($node->value, 0, $match[0][1]), "\n");

                $routeNames[] = [$name, $line, null];
            }
        }

        return $routeNames;
    }
}
