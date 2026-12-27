<?php

namespace ModelForeignKeySchemaDependency;

use App\Address;

function usesForeignKey(Address $address): int
{
    return $address->user_id;
}
