<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * A model whose columns are documented with `@property` annotations, the way
 * `php artisan ide-helper:models` generates them.
 *
 * @property int $id
 * @property string $name
 * @property string $propertyDefinedOnlyInAnnotation
 */
class DocumentedUser extends Model
{
    /** @var string */
    protected $table = 'users';
}
