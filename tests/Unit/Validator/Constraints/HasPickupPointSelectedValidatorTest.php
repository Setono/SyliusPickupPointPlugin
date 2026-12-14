<?php

declare(strict_types=1);

namespace Setono\SyliusPickupPointPlugin\Tests\Unit\Validator\Constraints;

use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Setono\SyliusPickupPointPlugin\DTO\PickupPoint;
use Setono\SyliusPickupPointPlugin\Model\ShipmentInterface;
use Setono\SyliusPickupPointPlugin\Model\ShippingMethodInterface;
use Setono\SyliusPickupPointPlugin\Validator\Constraints\HasPickupPointSelected;
use Setono\SyliusPickupPointPlugin\Validator\Constraints\HasPickupPointSelectedValidator;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

final class HasPickupPointSelectedValidatorTest extends ConstraintValidatorTestCase
{
    use ProphecyTrait;

    public function testItDoesNotViolateWhenTheMethodHasNoPickupPointProvider(): void
    {
        $this->validator->validate($this->shipment(hasProvider: false, hasPickupPoint: false)->reveal(), new HasPickupPointSelected());

        $this->assertNoViolation();
    }

    public function testItDoesNotViolateWhenAPickupPointIsSelected(): void
    {
        $this->validator->validate($this->shipment(hasProvider: true, hasPickupPoint: true)->reveal(), new HasPickupPointSelected());

        $this->assertNoViolation();
    }

    public function testItViolatesWhenTheProviderIsSetButNoPickupPointIsSelected(): void
    {
        $constraint = new HasPickupPointSelected();

        $this->validator->validate($this->shipment(hasProvider: true, hasPickupPoint: false)->reveal(), $constraint);

        $this->buildViolation($constraint->pickupPointNotBlank)->atPath('property.path.pickupPoint')->assertRaised();
    }

    public function testItViolatesWhenThePickupPointComesFromAnotherProvider(): void
    {
        $constraint = new HasPickupPointSelected();

        $this->validator->validate($this->shipment(hasProvider: true, hasPickupPoint: true, pickupPointProvider: 'gls')->reveal(), $constraint);

        $this->buildViolation($constraint->pickupPointOfOtherProvider)->atPath('property.path.pickupPoint')->assertRaised();
    }

    protected function createValidator(): ConstraintValidatorInterface
    {
        return new HasPickupPointSelectedValidator();
    }

    /**
     * @return ObjectProphecy<ShipmentInterface>
     */
    private function shipment(bool $hasProvider, bool $hasPickupPoint, string $pickupPointProvider = 'faker'): ObjectProphecy
    {
        $method = $this->prophesize(ShippingMethodInterface::class);
        $method->hasPickupPointProvider()->willReturn($hasProvider);
        $method->getPickupPointProvider()->willReturn($hasProvider ? 'faker' : null);

        $pickupPoint = null;
        if ($hasPickupPoint) {
            $pickupPoint = new PickupPoint();
            $pickupPoint->provider = $pickupPointProvider;
            $pickupPoint->id = '0';
        }

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getMethod()->willReturn($method->reveal());
        $shipment->hasPickupPoint()->willReturn($hasPickupPoint);
        $shipment->getPickupPoint()->willReturn($pickupPoint);

        return $shipment;
    }
}
