<?php

declare(strict_types=1);

namespace Setono\SyliusPickupPointPlugin\Tests\Unit\DependencyInjection;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractExtensionTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Setono\SyliusPickupPointPlugin\DependencyInjection\SetonoSyliusPickupPointExtension;
use Setono\SyliusPickupPointPlugin\Provider\FakerProvider;
use Setono\SyliusPickupPointPlugin\Registry\ProviderRegistry;
use Symfony\Component\DependencyInjection\Compiler\AttributeAutoconfigurationPass;
use Symfony\Component\DependencyInjection\Compiler\ResolveInstanceofConditionalsPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;

final class SetonoSyliusPickupPointExtensionTest extends AbstractExtensionTestCase
{
    protected function getMinimalConfiguration(): array
    {
        return [
            'providers' => [
                'faker' => false,
                'dao' => false,
                'gls' => false,
                'post_nord' => false,
            ],
        ];
    }

    protected function getContainerExtensions(): array
    {
        return [
            new SetonoSyliusPickupPointExtension(),
        ];
    }

    public function testItRegistersTheProviderRegistry(): void
    {
        $this->load();

        $this->assertContainerBuilderHasService(ProviderRegistry::class);
    }

    public function testItTagsAClassWithTheAsProviderAttributeAsAProvider(): void
    {
        $this->load();

        $this->container->register('acme_provider', FakerProvider::class)->setAutoconfigured(true);

        (new AttributeAutoconfigurationPass())->process($this->container);
        (new ResolveInstanceofConditionalsPass())->process($this->container);

        $this->assertContainerBuilderHasServiceDefinitionWithTag('acme_provider', 'setono_sylius_pickup_point.provider', [
            'code' => 'faker',
            'name' => 'Faker',
        ]);
    }

    public function testItLoadsTheFakerProviderOutsideProduction(): void
    {
        $this->setParameter('kernel.environment', 'dev');

        $this->load(['providers' => ['faker' => true]]);

        $this->assertContainerBuilderHasService('setono_sylius_pickup_point.provider.faker', FakerProvider::class);
    }

    public function testItRefusesTheFakerProviderInProduction(): void
    {
        $this->setParameter('kernel.environment', 'prod');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage("You can't use faker provider in production environment.");

        $this->load(['providers' => ['faker' => true]]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function carrierProviders(): iterable
    {
        yield 'dao' => ['dao', 'SetonoDAOBundle'];
        yield 'gls' => ['gls', 'SetonoGlsWebserviceBundle'];
        yield 'post_nord' => ['post_nord', 'SetonoPostNordBundle'];
    }

    #[DataProvider('carrierProviders')]
    public function testItLoadsACarrierProviderWhenItsBundleIsRegistered(string $provider, string $bundle): void
    {
        $this->setParameter('kernel.bundles', [$bundle => 'Setono\\' . $bundle]);

        $this->load(['providers' => [$provider => true]]);

        $this->assertContainerBuilderHasService('setono_sylius_pickup_point.provider.' . $provider);
    }

    public function testItShowsThePickupPointInTheShopOrderSummary(): void
    {
        $addresses = $this->prependedOrderSummaryAddresses(withShopBundle: true);

        self::assertSame(
            '@SetonoSyliusPickupPointPlugin/shop/order/show/summary/addresses/pickupPoint.html.twig',
            $addresses['pickup_point']['template'] ?? null,
        );
    }

    public function testItHidesTheShippingAddressOfAPickupPointOrderWhenTheHookablesSupportConditions(): void
    {
        $addresses = $this->prependedOrderSummaryAddresses(withShopBundle: true);

        // CI runs this against twig-hooks versions with and without hookable conditions.
        if (!class_exists('Sylius\\TwigHooks\\Hookable\\Checker\\HookableConditionChecker')) {
            self::assertArrayNotHasKey('shipping', $addresses);

            return;
        }

        self::assertSame(['condition'], array_keys($addresses['shipping'] ?? []));
    }

    public function testItLeavesTheShippingAddressAloneWithoutTheShopBundle(): void
    {
        // Without the shop bundle, nothing defines the Sylius hookable: a condition alone would not compile.
        $addresses = $this->prependedOrderSummaryAddresses(withShopBundle: false);

        self::assertArrayNotHasKey('shipping', $addresses);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function prependedOrderSummaryAddresses(bool $withShopBundle): array
    {
        $container = new ContainerBuilder();
        if ($withShopBundle) {
            $container->registerExtension(new class() extends Extension {
                public function load(array $configs, ContainerBuilder $container): void
                {
                }

                public function getAlias(): string
                {
                    return 'sylius_shop';
                }
            });
        }

        (new SetonoSyliusPickupPointExtension())->prepend($container);

        /** @var array{hooks: array<string, array<string, array<string, mixed>>>} $config */
        $config = $container->getExtensionConfig('sylius_twig_hooks')[0];

        return $config['hooks']['sylius_shop.shared.order.show.summary.addresses'];
    }

    #[DataProvider('carrierProviders')]
    public function testItRefusesACarrierProviderWithoutItsBundle(string $provider, string $bundle): void
    {
        $this->setParameter('kernel.bundles', []);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(sprintf('You should use %s or disable %s provider.', $bundle, $provider));

        $this->load(['providers' => [$provider => true]]);
    }
}
