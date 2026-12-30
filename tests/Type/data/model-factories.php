<?php

namespace ModelFactories;

use App\Post;
use App\Shapes\Circle;
use App\Shapes\Cube;
use App\Shapes\Ellipse;
use App\Shapes\Hexagon;
use App\Shapes\Oval;
use App\Shapes\Polygon;
use App\Shapes\Rhombus;
use App\Shapes\Shape;
use App\Shapes\Square;
use App\Shapes\Wedge;
use App\User;
use Database\Factories\UserFactory;

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Eloquent\Model;
use function PHPStan\Testing\assertType;

function test(?int $foo): void {
    assertType('Database\Factories\UserFactory', User::factory());
    assertType('Database\Factories\UserFactory', User::factory()->new());
    assertType('App\User', User::factory()->createOne());
    assertType('App\User', User::factory()->createOneQuietly());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory()->createMany([]));
    assertType('App\User', User::factory()->makeOne());

    assertType('App\User', User::factory()->create());
    assertType('App\User', User::factory()->createQuietly());
    assertType('App\User', User::factory()->make());

    assertType('App\User', User::factory()->configure()->create());
    assertType('App\User', User::factory()->configure()->createQuietly());
    assertType('App\User', User::factory()->configure()->make());

    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory(2)->create());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory(2)->createQuietly());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory(2)->make());
    assertType('App\User', User::factory(2)->createOneQuietly());

    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory()->count(1)->create());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory()->count(1)->createQuietly());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory()->count(1)->make());
    assertType('App\User', User::factory()->count(2)->createOneQuietly());

    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory()->times(1)->create());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory()->times(1)->createQuietly());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory()->times(1)->make());
    assertType('App\User', User::factory()->times(2)->createOneQuietly());

    assertType('App\User', User::factory(2)->count(null)->create());
    assertType('App\User', User::factory(2)->count(null)->createQuietly());
    assertType('App\User', User::factory(2)->count(null)->createOneQuietly());
    assertType('App\User', User::factory(2)->count(null)->make());

    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory(2)->times(3)->create());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory(2)->times(3)->createQuietly());
    assertType('App\User', User::factory(2)->times(3)->createOneQuietly());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory(2)->times(3)->make());

    assertType('App\User', User::factory(2)->state(['foo'])->count(null)->create());
    assertType('App\User', User::factory(2)->state(['foo'])->count(null)->createQuietly());
    assertType('App\User', User::factory(2)->state(['foo'])->count(null)->createOneQuietly());
    assertType('App\User', User::factory(2)->state(['foo'])->count(null)->make());

    assertType('Database\Factories\UserFactory', User::factory()->hasPosts());
    assertType('Database\Factories\UserFactory', User::factory()->hasPosts(3));
    assertType('Database\Factories\UserFactory', User::factory()->hasPosts(['active' => 0]));
    assertType('App\User', User::factory()->hasPosts(3, ['active' => 0])->createOne());
    assertType('Database\Factories\UserFactory', User::factory()->forParent());
    assertType('Database\Factories\UserFactory', User::factory()->forParent(['meta' => ['foo']]));

    assertType('Database\Factories\UserFactory', User::factory()->unverified());
    assertType('Database\Factories\UserFactory', User::factory()->afterMaking(fn (User $user) => $user));
    assertType('Database\Factories\UserFactory', User::factory()->afterCreating(fn (User $user) => $user));
    assertType('Database\Factories\Domain\Foo\UserFactory', \App\Domain\Foo\User::factory());

    assertType('Database\Factories\Post\PostFactory', Post::factory());
    assertType('Database\Factories\Post\PostFactory', Post::factory()->new());
    assertType('App\Post', Post::factory()->createOne());
    assertType('App\Post', Post::factory()->createOneQuietly());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\Post>', Post::factory()->createMany([]));
    assertType('App\Post', Post::factory()->makeOne());
    assertType('Database\Factories\Post\PostFactory', Post::factory()->afterMaking(fn (Post $post) => $post));
    assertType('Database\Factories\Post\PostFactory', Post::factory()->afterCreating(fn (Post $post) => $post));

    assertType('App\User|Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory()->count($foo)->create());
    assertType('App\User|Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory()->count($foo)->createQuietly());
    assertType('App\User|Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory()->count($foo)->make());

    assertType('App\User|Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory($foo)->create());
    assertType('App\User|Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory($foo)->createQuietly());
    assertType('App\User|Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory($foo)->make());

    assertType('Database\Factories\UserFactory', User::factory()->trashed());
    assertType('*ERROR*', Post::factory()->trashed());

    assertType('ModelFactories\TagFactory', Tag::factory());
    assertType('ModelFactories\Tag', Tag::factory()->create());
    assertType('Illuminate\Database\Eloquent\Collection<int, ModelFactories\Tag>', Tag::factory(3)->create());
    assertType('ModelFactories\TagFactory', SpecialTag::factory());
    assertType('ModelFactories\VideoFactory', Video::factory());
    assertType('ModelFactories\Video', Video::factory()->create());
    assertType('ModelFactories\ImageFactory', Image::factory());

    assertType('Database\Factories\Shapes\ShapeFactory', Shape::factory());
    assertType('Database\Factories\Shapes\CircleFactory', Circle::factory());
    assertType('App\Shapes\Circle', Circle::factory()->create());
    assertType('Database\Factories\Shapes\ShapeFactory', Square::factory());
    assertType('Database\Factories\Shapes\PolygonFactory', Polygon::factory());
    assertType('Database\Factories\Shapes\HexagonFactory', Hexagon::factory());
    assertType('Database\Factories\Shapes\EllipseFactory', Ellipse::factory());
    assertType('Database\Factories\Shapes\OvalFactory', Oval::factory());
    assertType('Database\Factories\Shapes\TriangleFactory', Wedge::factory());
    assertType('Database\Factories\Shapes\ShapeFactory', Rhombus::factory());
    assertType('Database\Factories\Shapes\RectangleFactory', Cube::factory());
}

function testFactoryUnion(?UserFactory $factory, bool $condition): void
{
    $factory ??= User::factory()->count(1);
    assertType('App\User|Illuminate\Database\Eloquent\Collection<int, App\User>', $factory->create());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', $factory->count(2)->create());
    assertType('App\User', $factory->count(null)->create());

    $single = $condition ? User::factory() : User::factory()->unverified();
    assertType('App\User', $single->create());

    $collection = $condition ? User::factory()->count(1) : User::factory()->count(2);
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', $collection->create());

    $singleThenCollection = $condition ? User::factory() : User::factory()->count(1);
    $collectionThenSingle = $condition ? User::factory()->count(1) : User::factory();
    assertType('App\User|Illuminate\Database\Eloquent\Collection<int, App\User>', $singleThenCollection->create());
    assertType('App\User|Illuminate\Database\Eloquent\Collection<int, App\User>', $collectionThenSingle->create());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', $singleThenCollection->count(2)->make());
    assertType('App\User', $collectionThenSingle->count(null)->createQuietly());

    if ($condition) {
        $branched = User::factory();
    } else {
        $branched = User::factory()->count(1);
    }

    assertType('App\User|Illuminate\Database\Eloquent\Collection<int, App\User>', $branched->make());
}

class Comment extends Model
{
    use HasFactory;

    /** @return CommentFactory */
    protected static function newFactory(): Factory
    {
        return CommentFactory::new();
    }

    private function test(): void
    {
        assertType('ModelFactories\CommentFactory', static::factory());
    }
}

/** @extends Factory<Comment> */
class CommentFactory extends Factory
{
    public function definition(): array
    {
        return [];
    }
}

class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    protected static string $factory = TagFactory::class;
}

class SpecialTag extends Tag
{
}

/** @extends Factory<Tag> */
class TagFactory extends Factory
{
    protected $model = Tag::class;

    public function definition(): array
    {
        return [];
    }
}

#[UseFactory(VideoFactory::class)]
class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory;
}

/** @extends Factory<Video> */
class VideoFactory extends Factory
{
    protected $model = Video::class;

    public function definition(): array
    {
        return [];
    }
}

class Image extends Model
{
    /** @use HasFactory<ImageFactory> */
    use HasFactory;

    protected static function newFactory(): ImageFactory|null
    {
        return null;
    }
}

/** @extends Factory<Image> */
class ImageFactory extends Factory
{
    protected $model = Image::class;

    public function definition(): array
    {
        return [];
    }
}
