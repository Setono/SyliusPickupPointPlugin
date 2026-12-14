<?php

declare(strict_types=1);

namespace Setono\SyliusPickupPointPlugin\Tests\Unit\Form\Extension;

use PHPUnit\Framework\TestCase;
use Setono\SyliusPickupPointPlugin\Form\Extension\ShippingMethodTypeExtension;
use Sylius\Bundle\ShippingBundle\Form\Type\ShippingMethodType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Forms;

final class ShippingMethodTypeExtensionTest extends TestCase
{
    public function testItIsAnAbstractTypeExtension(): void
    {
        self::assertInstanceOf(AbstractTypeExtension::class, new ShippingMethodTypeExtension([]));
    }

    public function testItExtendsShippingMethodType(): void
    {
        self::assertSame([ShippingMethodType::class], [...ShippingMethodTypeExtension::getExtendedTypes()]);
    }

    public function testItAddsAnOptionalChoiceOfTheProvidersByName(): void
    {
        $builder = Forms::createFormFactory()->createBuilder();

        (new ShippingMethodTypeExtension(['gls' => 'GLS', 'post_nord' => 'PostNord']))->buildForm($builder, []);

        $field = $builder->get('pickupPointProvider');
        self::assertInstanceOf(ChoiceType::class, $field->getType()->getInnerType());
        self::assertFalse($field->getRequired());
        self::assertSame(['GLS' => 'gls', 'PostNord' => 'post_nord'], $field->getOption('choices'));
    }
}
