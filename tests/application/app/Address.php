<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property string $address_id
 * @property string $nullable_address_id
 */
class Address extends Model
{
    protected $keyType = 'uuid';

    /** @return MorphTo<Model, Address> */
    public function addressable(): MorphTo
    {
        return $this->morphTo();
    }

    public static function registerDynamicRelations(): void
    {
        User::resolveRelationUsing('dynamicAddresses', fn (User $user) => $user->hasMany(self::class));
    }
}
