<?php

namespace MacroStaticnessIntegration;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/** @param Collection<int, string> $collection */
function callsMacros(Request $request, Collection $collection): void
{
    $request->validate([]);
    $collection->probeThisFirst();
    $collection->probeStatic();
    Collection::probeStatic();
    Route::facadeMacro();
    Request::validate([]);
    Collection::probeThisFirst();
}
