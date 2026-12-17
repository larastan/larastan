<?php

declare(strict_types=1);

namespace Tests\Rules\Data;

use App\DocumentedUser;
use Illuminate\Support\Collection;

class UnnecessaryCollectionCallsWithDocumentedProperties
{
    /** @return Collection<int, mixed> */
    public function pluckDocumentedColumn(): Collection
    {
        return DocumentedUser::all()->pluck('id');
    }

    /** @return Collection<int, mixed> */
    public function pluckAnnotationOnlyProperty(): Collection
    {
        return DocumentedUser::all()->pluck('propertyDefinedOnlyInAnnotation');
    }
}
