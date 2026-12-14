<?php

declare(strict_types=1);

namespace Setono\SyliusPickupPointPlugin\Tests\Unit\Provider;

use PHPUnit\Framework\TestCase;
use Setono\DAO\Client\ClientInterface;
use Setono\SyliusPickupPointPlugin\DTO\Address;
use Setono\SyliusPickupPointPlugin\DTO\PickupPoint;
use Setono\SyliusPickupPointPlugin\Provider\DAOProvider;

final class DAOProviderTest extends TestCase
{
    public function testItMapsTheNearestPakkeshopsToPickupPoints(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client
            ->expects(self::once())
            ->method('get')
            ->with('/DAOPakkeshop/FindPakkeshop.php', [
                'postnr' => '7100',
                'adresse' => 'Main Street 1',
                'antal' => 10,
            ])
            ->willReturn([
                'resultat' => [
                    'pakkeshops' => [self::pakkeshop('1234'), self::pakkeshop('5678')],
                ],
            ]);

        $pickupPoints = self::provider($client)->findPickupPoints(new Address('Main Street 1', '71 00', 'Vejle', 'DK'));

        self::assertCount(2, $pickupPoints);

        $first = $pickupPoints[0];
        self::assertSame('dao', $first->provider);
        self::assertSame('1234', $first->id);
        self::assertSame('Mediabox', $first->name);
        self::assertSame('Bilka Vejle 20', $first->address);
        self::assertSame('7100', $first->zipCode);
        self::assertSame('Vejle', $first->city);
        self::assertSame('DK', $first->country);
        self::assertSame('55.7119', $first->latitude);
        self::assertSame('9.539939', $first->longitude);

        self::assertSame('5678', $pickupPoints[1]->id);
    }

    public function testItReturnsAnEmptyListWhenTheStreetIsNull(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->expects(self::never())->method('get');

        self::assertSame([], self::provider($client)->findPickupPoints(new Address(null, '7100', 'Vejle', 'DK')));
    }

    public function testItReturnsAnEmptyListWhenThePostCodeIsNull(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->expects(self::never())->method('get');

        self::assertSame([], self::provider($client)->findPickupPoints(new Address('Main Street 1', null, 'Vejle', 'DK')));
    }

    public function testItReturnsAnEmptyListWhenTheResponseHasNoPakkeshops(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->method('get')->willReturn(['resultat' => []]);

        self::assertSame([], self::provider($client)->findPickupPoints(new Address('Main Street 1', '7100', 'Vejle', 'DK')));
    }

    public function testItReturnsAnEmptyListWhenThePakkeshopsAreNotAList(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->method('get')->willReturn(['resultat' => ['pakkeshops' => 'none']]);

        self::assertSame([], self::provider($client)->findPickupPoints(new Address('Main Street 1', '7100', 'Vejle', 'DK')));
    }

    public function testItFindsASinglePickupPoint(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client
            ->expects(self::once())
            ->method('get')
            ->with('/DAOPakkeshop/FindPakkeshop.php', ['shopid' => '1234'])
            ->willReturn([
                'resultat' => [
                    'pakkeshops' => [self::pakkeshop('1234')],
                ],
            ]);

        $pickupPoint = self::provider($client)->findPickupPoint('1234');

        self::assertInstanceOf(PickupPoint::class, $pickupPoint);
        self::assertSame('dao', $pickupPoint->provider);
        self::assertSame('1234', $pickupPoint->id);
        self::assertSame('Vejle', $pickupPoint->city);
    }

    public function testItReturnsNullWhenThePakkeshopIsNotFound(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->method('get')->willReturn(['resultat' => ['pakkeshops' => []]]);

        self::assertNull(self::provider($client)->findPickupPoint('does-not-exist'));
    }

    private static function provider(ClientInterface $client): DAOProvider
    {
        $provider = new DAOProvider($client);
        $provider->setCode('dao');

        return $provider;
    }

    /**
     * @return array<string, mixed>
     */
    private static function pakkeshop(string $id): array
    {
        return [
            'shopId' => $id,
            'navn' => 'Mediabox',
            'adresse' => 'Bilka Vejle 20',
            'postnr' => '7100',
            'bynavn' => 'Vejle',
            'udsortering' => 'E',
            'latitude' => 55.7119,
            'longitude' => 9.539939,
            'afstand' => 2.652,
            'aabningstider' => [
                'man' => '08:00 - 22:00',
                'tir' => '08:00 - 22:00',
                'ons' => '08:00 - 22:00',
                'tor' => '08:00 - 22:00',
                'fre' => '08:00 - 24:00',
                'lor' => '10:00 - 24:00',
                'son' => '10:00 - 22:00',
            ],
        ];
    }
}
