<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Container\Container;
use Illuminate\Contracts\Container\Container as ContainerContract;
use Illuminate\Contracts\View\Factory;
use Larastan\Larastan\Types\ViewStringType;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\StringType;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ViewStringTypeTest extends TestCase
{
    private ContainerContract $originalContainer;

    private Container $container;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalContainer = Container::getInstance();
        $this->container         = new Container();
        Container::setInstance($this->container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->originalContainer);

        parent::tearDown();
    }

    #[Test]
    public function it_cannot_determine_acceptance_without_a_view_factory(): void
    {
        $type = new ViewStringType();

        self::assertTrue($type->accepts(new ConstantStringType('some::view'), true)->maybe());
    }

    #[Test]
    public function it_cannot_determine_subtyping_without_a_view_factory(): void
    {
        $type = new ViewStringType();

        self::assertTrue($type->isSuperTypeOf(new ConstantStringType('some::view'))->maybe());
    }

    #[Test]
    public function it_checks_view_names_when_a_factory_is_available(): void
    {
        $factory = $this->createStub(Factory::class);
        $factory->method('exists')->willReturnMap([
            ['home', true],
            ['missing', false],
        ]);
        $this->container->instance(Factory::class, $factory);

        $type = new ViewStringType();

        self::assertTrue($type->accepts(new ConstantStringType('home'), true)->yes());
        self::assertTrue($type->accepts(new ConstantStringType('missing'), true)->no());
        self::assertTrue($type->isSuperTypeOf(new ConstantStringType('home'))->yes());
        self::assertTrue($type->isSuperTypeOf(new ConstantStringType('missing'))->no());
    }

    #[Test]
    public function it_keeps_non_constant_type_relationships(): void
    {
        $type = new ViewStringType();

        self::assertTrue($type->accepts(new StringType(), true)->maybe());
        self::assertTrue($type->isSuperTypeOf(new StringType())->maybe());
        self::assertTrue($type->accepts(new IntegerType(), true)->no());
        self::assertTrue($type->isSuperTypeOf(new IntegerType())->no());
        self::assertTrue($type->accepts(new ViewStringType(), true)->yes());
        self::assertTrue($type->isSuperTypeOf(new ViewStringType())->yes());
    }
}
