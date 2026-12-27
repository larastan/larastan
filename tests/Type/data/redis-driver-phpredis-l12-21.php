<?php

namespace RedisDriverPhpRedisL1221;

use Illuminate\Redis\RedisManager;
use Illuminate\Support\Facades\Redis;

use function PHPStan\Testing\assertType;

function test(RedisManager $manager): void
{
    // Laravel accepts enums as connection names since 12.21
    assertType('static-Closure(string|UnitEnum|null=): Illuminate\Redis\Connections\PhpRedisConnection', Redis::connection(...));
    assertType('Closure(string|UnitEnum|null=): Illuminate\Redis\Connections\PhpRedisConnection', $manager->connection(...));
}
