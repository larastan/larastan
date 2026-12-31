<?php

namespace EnumManagerMethods;

use ArrayIterator;
use Illuminate\Support\Manager;
use Iterator;

use function PHPStan\Testing\assertType;

enum BackedDriver: string
{
    case DefaultDriver = 'in_memory';
}

enum IntegerDriver: int
{
    case InMemory = 1;
}

enum UnitDriver
{
    case InMemory;
}

abstract class IteratorManager extends Manager
{
    /** @return Iterator<int, string> */
    protected function createInMemoryDriver(): Iterator
    {
        return new ArrayIterator(['value']);
    }
}

class BackedEnumManager extends IteratorManager
{
    public function getDefaultDriver(): BackedDriver
    {
        return BackedDriver::DefaultDriver;
    }
}

class IntegerEnumManager extends IteratorManager
{
    public function getDefaultDriver(): IntegerDriver
    {
        return IntegerDriver::InMemory;
    }

    /** @return Iterator<int, string> */
    protected function create1Driver(): Iterator
    {
        return $this->createInMemoryDriver();
    }
}

class UnitEnumManager extends IteratorManager
{
    public function getDefaultDriver(): UnitDriver
    {
        return UnitDriver::InMemory;
    }
}

function test(BackedEnumManager $backed, IntegerEnumManager $integer, UnitEnumManager $unit): void
{
    assertType('string', $backed->current());
    assertType('string', $integer->current());
    assertType('string', $unit->current());
}
