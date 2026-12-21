<?php

declare(strict_types=1);

namespace Reflection;

use App\Account;
use App\Post;
use App\PostBuilder;
use App\User;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class BuilderMethodsStaticnessTest extends PHPStanTestCase
{
    #[Test]
    #[DataProvider('forwardedMethodProvider')]
    public function it_only_makes_methods_forwarded_from_a_model_static(string $receiver, string $methodName, bool $isStatic): void
    {
        self::getContainer();

        $type = self::receiverType($receiver);

        $this->assertTrue($type->hasMethod($methodName)->yes());
        $this->assertSame($isStatic, $type->getMethod($methodName, new OutOfClassScope())->isStatic());
    }

    public static function forwardedMethodProvider(): Generator
    {
        // Model::__callStatic() forwards to a new builder.
        yield 'model to builder method' => ['model', 'where', true];
        yield 'model to query builder method' => ['model', 'whereNull', true];
        yield 'model to scope' => ['model', 'active', true];

        // A builder forwards to the query builder and the model's scopes on itself.
        yield 'builder to query builder method' => ['builder', 'whereNull', false];
        yield 'builder to scope' => ['builder', 'active', false];
        yield 'builder to dynamic where' => ['builder', 'whereEmail', false];
        yield 'custom builder to query builder method' => ['custom builder', 'count', false];

        // A relation forwards to the related model's builder.
        yield 'relation to builder method' => ['relation', 'where', false];
        yield 'relation to query builder method' => ['relation', 'count', false];
    }

    private static function receiverType(string $receiver): Type
    {
        return match ($receiver) {
            'model' => new ObjectType(User::class),
            'builder' => new GenericObjectType(Builder::class, [new ObjectType(User::class)]),
            'custom builder' => new GenericObjectType(PostBuilder::class, [new ObjectType(Post::class)]),
            'relation' => new GenericObjectType(HasMany::class, [new ObjectType(Account::class), new ObjectType(User::class)]),
        };
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../extension.neon'];
    }
}
