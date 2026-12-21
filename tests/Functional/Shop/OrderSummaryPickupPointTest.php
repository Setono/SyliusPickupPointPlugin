<?php

declare(strict_types=1);

namespace Setono\SyliusPickupPointPlugin\Tests\Functional\Shop;

use Doctrine\ORM\EntityManagerInterface;
use Setono\SyliusPickupPointPlugin\DTO\PickupPoint;
use Setono\SyliusPickupPointPlugin\Model\ShipmentInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

/**
 * Renders the addresses of the shop order summary (shared by the checkout complete step and the customer's order
 * page) through the real twig-hook configuration: the pickup point card, and the Sylius shipping address card the
 * plugin hides when the order's only shipment goes to a pickup point.
 */
final class OrderSummaryPickupPointTest extends KernelTestCase
{
    public function testItShowsThePickupPointInsteadOfTheShippingAddress(): void
    {
        $order = $this->orderWithOneShipment();
        $shipment = $order->getShipments()->first();
        self::assertInstanceOf(ShipmentInterface::class, $shipment);
        $shipment->setPickupPoint($this->pickupPoint());

        $crawler = $this->renderAddresses($order);

        self::assertCount(1, $crawler->filter('.setono-sylius-pickup-point-summary'));
        self::assertStringContainsString('Post office #42', $crawler->filter('.setono-sylius-pickup-point-summary')->text());
        self::assertStringContainsString('Main Street 1', $crawler->filter('.setono-sylius-pickup-point-summary')->text());
        self::assertStringContainsString(
            (string) $order->getShippingAddress()?->getFullName(),
            $crawler->filter('.setono-sylius-pickup-point-summary')->text(),
        );
        // Hiding the Sylius card needs hookable conditions: without them, both cards are shown.
        self::assertCount(
            class_exists('Sylius\\TwigHooks\\Hookable\\Checker\\HookableConditionChecker') ? 0 : 1,
            $crawler->filter('[data-test-shipping-address]'),
        );
        self::assertCount(1, $crawler->filter('[data-test-billing-address]'));
    }

    public function testItKeepsTheShippingAddressWithoutAPickupPoint(): void
    {
        $order = $this->orderWithOneShipment();
        $shipment = $order->getShipments()->first();
        self::assertInstanceOf(ShipmentInterface::class, $shipment);
        $shipment->setPickupPoint(null);

        $crawler = $this->renderAddresses($order);

        self::assertCount(0, $crawler->filter('.setono-sylius-pickup-point-summary'));
        self::assertCount(1, $crawler->filter('[data-test-shipping-address]'));
    }

    public function testItKeepsTheShippingAddressWhenAnotherShipmentIsDeliveredHome(): void
    {
        $order = $this->orderWithOneShipment();
        $pickupPointShipment = $order->getShipments()->first();
        self::assertInstanceOf(ShipmentInterface::class, $pickupPointShipment);
        $pickupPointShipment->setPickupPoint($this->pickupPoint());

        /** @var FactoryInterface<ShipmentInterface> $shipmentFactory */
        $shipmentFactory = self::getContainer()->get('sylius.factory.shipment');
        $homeShipment = $shipmentFactory->createNew();
        $homeShipment->setMethod($pickupPointShipment->getMethod());
        $order->addShipment($homeShipment);

        $crawler = $this->renderAddresses($order);

        self::assertCount(1, $crawler->filter('.setono-sylius-pickup-point-summary'));
        self::assertCount(1, $crawler->filter('[data-test-shipping-address]'));
    }

    private function renderAddresses(OrderInterface $order): Crawler
    {
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        $html = $twig
            ->createTemplate("{% hook 'sylius_shop.shared.order.show.summary.addresses' with { order: order } %}")
            ->render(['order' => $order])
        ;

        return new Crawler('<div>' . $html . '</div>');
    }

    private function orderWithOneShipment(): OrderInterface
    {
        self::bootKernel();

        /** @var EntityManagerInterface $manager */
        $manager = self::getContainer()->get('doctrine.orm.entity_manager');

        // The Sylius order fixtures are randomized: take any order that has a shipping address and exactly one shipment.
        foreach ($manager->getRepository(OrderInterface::class)->findBy([], ['id' => 'ASC'], 100) as $order) {
            if ($order instanceof OrderInterface && null !== $order->getShippingAddress() && 1 === $order->getShipments()->count()) {
                return $order;
            }
        }

        self::fail('No order with a shipping address and one shipment found — were the test fixtures loaded?');
    }

    private function pickupPoint(): PickupPoint
    {
        $pickupPoint = new PickupPoint();
        $pickupPoint->provider = 'faker';
        $pickupPoint->id = '42';
        $pickupPoint->name = 'Post office #42';
        $pickupPoint->address = 'Main Street 1';
        $pickupPoint->zipCode = '9000';
        $pickupPoint->city = 'Aalborg';
        $pickupPoint->country = 'DK';

        return $pickupPoint;
    }
}
