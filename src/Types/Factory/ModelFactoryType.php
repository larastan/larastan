<?php

declare(strict_types=1);

namespace Larastan\Larastan\Types\Factory;

use PHPStan\Reflection\ClassReflection;
use PHPStan\TrinaryLogic;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

class ModelFactoryType extends ObjectType
{
    private readonly TrinaryLogic $isSingleModel;

    public function __construct(
        string $className,
        Type|null $subtractedType = null,
        ClassReflection|null $classReflection = null,
        TrinaryLogic|null $isSingleModel = null,
    ) {
        parent::__construct($className, $subtractedType, $classReflection);

        $this->isSingleModel = $isSingleModel ?? TrinaryLogic::createMaybe();
    }

    public function isSingleModel(): TrinaryLogic
    {
        return $this->isSingleModel;
    }

    public function equals(Type $type): bool
    {
        return $type instanceof self
            && parent::equals($type)
            && $this->isSingleModel->equals($type->isSingleModel);
    }

    public function tryUnion(Type $otherType): Type|null
    {
        if ($otherType instanceof self && parent::equals($otherType)) {
            $otherIsSingleModel = $otherType->isSingleModel;
        } elseif ($otherType->equals(new ObjectType($this->getClassName(), $this->getSubtractedType()))) {
            // A factory supplied by the caller may already have a count.
            $otherIsSingleModel = TrinaryLogic::createMaybe();
        } else {
            return parent::tryUnion($otherType);
        }

        return new self(
            $this->getClassName(),
            $this->getSubtractedType(),
            $this->getClassReflection(),
            TrinaryLogic::extremeIdentity($this->isSingleModel, $otherIsSingleModel),
        );
    }

    protected function describeAdditionalCacheKey(): string
    {
        return $this->isSingleModel->describe();
    }
}
