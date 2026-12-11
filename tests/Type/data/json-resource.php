<?php

namespace JsonResourceType;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

use function PHPStan\Testing\assertType;

class UserResource extends JsonResource
{
    public static function forUsers(mixed $users): void
    {
        assertType(
            'Illuminate\Http\Resources\Json\AnonymousResourceCollection<static(JsonResourceType\UserResource)>',
            static::collection($users),
        );
    }
}

class OtherResource extends JsonResource
{
}

final class FinalUserResource extends JsonResource
{
}

final class FinalPostResource extends JsonResource
{
}

/**
 * @template T of FinalUserResource|FinalPostResource
 *
 * @param  class-string<T>  $resourceClass
 * @return AnonymousResourceCollection<T>
 */
function makeFinalCollection(string $resourceClass, mixed $items): AnonymousResourceCollection
{
    $collection = $resourceClass::collection($items);
    assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<T of JsonResourceType\FinalPostResource|JsonResourceType\FinalUserResource (function JsonResourceType\makeFinalCollection(), argument)>', $collection);

    return $collection;
}

/**
 * @param  class-string<FinalUserResource|FinalPostResource>  $resourceClass
 * @return AnonymousResourceCollection<FinalUserResource>|AnonymousResourceCollection<FinalPostResource>
 */
function makeUnionCollection(string $resourceClass, mixed $items): AnonymousResourceCollection
{
    $collection = $resourceClass::collection($items);
    assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<JsonResourceType\FinalPostResource>|Illuminate\Http\Resources\Json\AnonymousResourceCollection<JsonResourceType\FinalUserResource>', $collection);

    return $collection;
}

/**
 * @template T of FinalUserResource|FinalPostResource
 *
 * @param  class-string<T>  $resourceClass
 * @return class-string<T|OtherResource>
 */
function makeMixedTemplateCollectionCollects(string $resourceClass, bool $useOther, mixed $items): string
{
    $selected = $useOther ? OtherResource::class : $resourceClass;
    $collects = $selected::collection($items)->collects;
    assertType('class-string<JsonResourceType\OtherResource>|class-string<T of JsonResourceType\FinalPostResource|JsonResourceType\FinalUserResource (function JsonResourceType\makeMixedTemplateCollectionCollects(), argument)>', $collects);

    return $collects;
}

/**
 * @template T of UserResource|CustomCollectionResource
 *
 * @param  class-string<T>  $resourceClass
 * @return AnonymousResourceCollection<UserResource>|CustomUserCollection
 */
function makeMixedOverrideTemplateCollection(string $resourceClass, mixed $items): ResourceCollection
{
    $collection = $resourceClass::collection($items);
    assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<JsonResourceType\UserResource>|JsonResourceType\CustomUserCollection', $collection);

    return $collection;
}

class PlainResourceCollection extends ResourceCollection
{
}

class CustomUserCollection extends ResourceCollection
{
    public $collects = UserResource::class;
}

/**
 * @template T
 */
class TypedResource extends JsonResource
{
}

class CustomCollectionResource extends JsonResource
{
    public static function fromParent(mixed $users): void
    {
        assertType(
            'JsonResourceType\CustomUserCollection',
            parent::collection($users),
        );
    }

    /**
     * @param  mixed  $resource
     */
    protected static function newCollection($resource): CustomUserCollection
    {
        return new CustomUserCollection($resource);
    }
}

class OverriddenCollectionMethodResource extends JsonResource
{
    /**
     * @param  mixed  $resource
     * @return AnonymousResourceCollection<OtherResource>
     */
    public static function collection($resource): AnonymousResourceCollection
    {
        return new AnonymousResourceCollection($resource, OtherResource::class);
    }
}

/**
 * @param  class-string<UserResource>  $resourceClass
 * @param  class-string<UserResource|CustomCollectionResource>  $mixedResourceClass
 * @param  class-string<UserResource|OverriddenCollectionMethodResource>  $mixedCollectionOverrideClass
 * @param  TypedResource<string>|CustomCollectionResource  $typedOrCustom
 */
function test(
    mixed $users,
    string $resourceClass,
    string $mixedResourceClass,
    string $mixedCollectionOverrideClass,
    TypedResource|CustomCollectionResource $typedOrCustom,
    AnonymousResourceCollection $unparameterized,
    PlainResourceCollection $plainCollection,
): void {
    $collection = UserResource::collection($users);

    assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<JsonResourceType\UserResource>', $collection);
    assertType('class-string<JsonResourceType\UserResource>', $collection->collects);
    assertType('Illuminate\Support\Collection<(int|string), JsonResourceType\UserResource>|Illuminate\Support\LazyCollection<(int|string), JsonResourceType\UserResource>|null', $collection->collection);
    assertType('Traversable<(int|string), JsonResourceType\UserResource>', $collection->getIterator());

    foreach ($collection as $item) {
        assertType('JsonResourceType\UserResource', $item);
    }

    assertType(
        'Illuminate\Http\Resources\Json\AnonymousResourceCollection<JsonResourceType\UserResource>',
        new AnonymousResourceCollection($users, UserResource::class),
    );

    assertType(
        'Illuminate\Http\Resources\Json\AnonymousResourceCollection<JsonResourceType\UserResource>',
        $resourceClass::collection($users),
    );

    assertType(
        'JsonResourceType\CustomUserCollection',
        CustomCollectionResource::collection($users),
    );

    assertType(
        'Illuminate\Http\Resources\Json\AnonymousResourceCollection<JsonResourceType\OtherResource>',
        OverriddenCollectionMethodResource::collection($users),
    );

    assertType(
        'Illuminate\Http\Resources\Json\AnonymousResourceCollection<JsonResourceType\UserResource>|JsonResourceType\CustomUserCollection',
        $mixedResourceClass::collection($users),
    );

    assertType(
        'Illuminate\Http\Resources\Json\AnonymousResourceCollection<JsonResourceType\OtherResource>|Illuminate\Http\Resources\Json\AnonymousResourceCollection<JsonResourceType\UserResource>',
        $mixedCollectionOverrideClass::collection($users),
    );

    assertType(
        'Illuminate\Http\Resources\Json\AnonymousResourceCollection<JsonResourceType\TypedResource<string>>|JsonResourceType\CustomUserCollection',
        $typedOrCustom::collection($users),
    );

    assertType('class-string<Illuminate\Http\Resources\Json\JsonResource>', $unparameterized->collects);
    assertType('Illuminate\Support\Collection<(int|string), Illuminate\Http\Resources\Json\JsonResource>|Illuminate\Support\LazyCollection<(int|string), Illuminate\Http\Resources\Json\JsonResource>|null', $unparameterized->collection);

    foreach ($unparameterized as $item) {
        assertType('Illuminate\Http\Resources\Json\JsonResource', $item);
    }

    assertType('class-string<Illuminate\Http\Resources\Json\JsonResource>|null', $plainCollection->collects);
    assertType('Illuminate\Support\Collection<(int|string), mixed>|Illuminate\Support\LazyCollection<(int|string), mixed>|null', $plainCollection->collection);
    assertType('Traversable<(int|string), mixed>', $plainCollection->getIterator());

    foreach ($plainCollection as $item) {
        assertType('mixed', $item);
    }
}
