<?php

namespace ForwardedInstanceMethodsIntegration;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Session\SessionManager;

function callsForwardedMethods(Application $app, SessionManager $session): void
{
    $app->getCachedConfigPath();
    $session->has('key');
    $app::inferBasePath();
    Application::getCachedConfigPath();
    SessionManager::has('key');
}
