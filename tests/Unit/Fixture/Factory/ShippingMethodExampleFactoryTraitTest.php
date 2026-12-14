<?php

declare(strict_types=1);

namespace Setono\SyliusPickupPointPlugin\Tests\Unit\Fixture\Factory;

use PHPUnit\Framework\TestCase;
use Setono\SyliusPickupPointPlugin\Fixture\Factory\ShippingMethodExampleFactoryTrait;
use Setono\SyliusPickupPointPlugin\Model\ShippingMethodInterface;

final class ShippingMethodExampleFactoryTraitTest extends TestCase
{
    /**
     * A factory that uses the trait without {@see ShippingMethodExampleFactoryTrait::configurePickupPointOptions()}
     * gets its options unvalidated, so the trait itself has to skip a provider that is not a string.
     */
    public function testItIgnoresAProviderThatIsNotAString(): void
    {
        $shippingMethod = $this->createMock(ShippingMethodInterface::class);
        $shippingMethod->expects(self::never())->method('setPickupPointProvider');

        $factory = new class() {
            use ShippingMethodExampleFactoryTrait;

            public function apply(ShippingMethodInterface $shippingMethod, array $options): void
            {
                $this->setPickupPointOptions($shippingMethod, $options);
            }
        };

        $factory->apply($shippingMethod, ['pickup_point_provider' => 123]);
    }
}
