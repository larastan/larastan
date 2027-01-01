<?php

declare(strict_types=1);

namespace Larastan\Larastan\Concerns;

use Illuminate\Contracts\Config\Repository as ConfigRepository;

use function array_keys;
use function in_array;
use function is_array;
use function is_string;

trait LoadsAuthModel
{
    /** @return list<string> */
    private function getAuthModels(ConfigRepository $config, string|null $guard = null): array
    {
        $guards    = $config->get('auth.guards');
        $providers = $config->get('auth.providers');

        if (! is_array($guards) || ! is_array($providers)) {
            return [];
        }

        $authModels = [];

        foreach ($guard === null ? array_keys($guards) : [$guard] as $guardName) {
            $guardConfig = $guards[$guardName] ?? null;
            $provider    = is_array($guardConfig) ? $guardConfig['provider'] ?? null : null;

            if (! is_string($provider)) {
                continue;
            }

            $providerConfig = $providers[$provider] ?? null;
            $authModel      = is_array($providerConfig) ? $providerConfig['model'] ?? null : null;

            if (! is_string($authModel) || $authModel === '' || in_array($authModel, $authModels, strict: true)) {
                continue;
            }

            $authModels[] = $authModel;
        }

        return $authModels;
    }
}
