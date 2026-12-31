<?php

namespace ManagerMethods;

use EmptyIterator;
use Illuminate\Support\Manager;
use Iterator;

use function PHPStan\Testing\assertType;

/** @template T */
class IteratorManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return 'empty';
    }

    /** @return Iterator<int, T> */
    protected function createEmptyDriver(): Iterator
    {
        return new EmptyIterator();
    }
}

/**
 * @param IteratorManager<string> $strings
 * @param IteratorManager<int> $integers
 */
function test(IteratorManager $strings, IteratorManager $integers): void
{
    assertType('string', $strings->current());
    assertType('int', $integers->current());
}
