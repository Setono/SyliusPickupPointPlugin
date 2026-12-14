<?php

declare(strict_types=1);

namespace Setono\SyliusPickupPointPlugin\Validator\Constraints;

use Setono\SyliusPickupPointPlugin\Model\PickupPointProviderAwareInterface;
use Setono\SyliusPickupPointPlugin\Model\ShipmentInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class HasPickupPointSelectedValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (null === $value || '' === $value) {
            return;
        }

        if (!$constraint instanceof HasPickupPointSelected) {
            throw new UnexpectedTypeException($constraint, HasPickupPointSelected::class);
        }

        if (!$value instanceof ShipmentInterface) {
            return;
        }

        $method = $value->getMethod();

        if (!$method instanceof PickupPointProviderAwareInterface) {
            return;
        }

        if (!$method->hasPickupPointProvider()) {
            return;
        }

        // Both violations go to the path `pickupPoint`, where the form maps them to that field, whose errors the shipping
        // step renders. At the shipment itself they would bubble up to the root form, whose errors this step doesn't show.
        if (!$value->hasPickupPoint()) {
            $this->context
                ->buildViolation($constraint->pickupPointNotBlank)
                ->atPath('pickupPoint')
                ->addViolation()
            ;

            return;
        }

        // E.g. a point left over from a previously selected method: this method's carrier could not deliver there
        if ($value->getPickupPoint()?->provider !== $method->getPickupPointProvider()) {
            $this->context
                ->buildViolation($constraint->pickupPointOfOtherProvider)
                ->atPath('pickupPoint')
                ->addViolation()
            ;
        }
    }
}
