<?php

declare(strict_types=1);

namespace Tests\Unit\data;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Its table is not known before the application is booted. */
class ModelNeedingApplication extends Model
{
    public function getTable(): string
    {
        throw new LogicException('The application is not booted.');
    }
}
