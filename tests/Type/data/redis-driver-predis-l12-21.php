<?php

namespace RedisDriverPredisL1221;

use Illuminate\Redis\RedisManager;
use Illuminate\Support\Facades\Redis;

use function PHPStan\Testing\assertType;

function test(RedisManager $manager): void
{
    // Laravel accepts enums as connection names since 12.21
    assertType('static-Closure(string|UnitEnum|null=): Illuminate\Redis\Connections\PredisConnection', Redis::connection(...));
    assertType('Closure(string|UnitEnum|null=): Illuminate\Redis\Connections\PredisConnection', $manager->connection(...));
}
