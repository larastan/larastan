<?php

declare(strict_types=1);

namespace Tests;

/** PHPStan caches test containers by the literal config paths, before resolving `..` segments. */
final class TestConfig
{
    public const EXTENSION              = __DIR__ . '/../extension.neon';
    public const DEFAULT                = __DIR__ . '/phpstan-tests.neon';
    public const WITH_MIGRATIONS        = __DIR__ . '/Type/data/config-with-migrations.neon';
    public const CHECK_MODEL_PROPERTIES = __DIR__ . '/Type/data/config-check-model-properties.neon';
    public const CHECK_CONFIG_TYPES     = __DIR__ . '/Type/data/config-with-config-paths.neon';
    public const DYNAMIC_RELATIONS      = __DIR__ . '/Type/data/config-dynamic-relations.neon';
}
