<?php

declare(strict_types=1);

namespace Tests\Unit\SchemaAggregatorConstants;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class ModelWithoutDefaultForeignKey extends Model
{
    public function getForeignKey(): string
    {
        throw new LogicException('This model requires an explicit foreign key.');
    }
}
