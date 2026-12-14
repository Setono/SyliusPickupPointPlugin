<?php

declare(strict_types=1);

namespace Setono\SyliusPickupPointPlugin\Tests\Unit\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Setono\PostNord\Client\ClientInterface;
use Setono\PostNord\Client\Endpoint\ServicePointsEndpointInterface;
use Setono\PostNord\Request\Query\ServicePoints\ByIdsQuery;
use Setono\PostNord\Request\Query\ServicePoints\NearestByAddressQuery;
use Setono\PostNord\Response\ServicePoints\Address as ServicePointAddress;
use Setono\PostNord\Response\ServicePoints\ServicePoint;
use Setono\PostNord\Response\ServicePoints\ServicePointInformationResponse;
use Setono\SyliusPickupPointPlugin\DTO\Address;
use Setono\SyliusPickupPointPlugin\DTO\PickupPoint;
use Setono\SyliusPickupPointPlugin\Provider\PostNordProvider;

final class PostNordProviderTest extends TestCase
{
    public function testItMapsTheNearestServicePointsToPickupPoints(): void
    {
        $servicePoints = $this->createMock(ServicePointsEndpointInterface::class);
        $servicePoints
            ->expects(self::once())
            ->method('getNearestByAddress')
            ->with(self::equalTo(NearestByAddressQuery::create(
                streetName: 'Lille Torv',
                streetNumber: '6',
                postalCode: '8000',
                city: 'Aarhus',
                countryCode: 'DK',
            )))
            ->willReturn(new ServicePointInformationResponse([
                self::servicePoint('1234', 'Føtex Aarhus'),
                self::servicePoint('5678', 'Netto Aarhus'),
            ]));

        $pickupPoints = $this->provider($servicePoints)->findPickupPoints(new Address('Lille Torv 6', '8000', 'Aarhus', 'DK'));

        self::assertCount(2, $pickupPoints);

        $first = $pickupPoints[0];
        self::assertSame('post_nord', $first->provider);
        self::assertSame('1234', $first->id);
        self::assertSame('Føtex Aarhus', $first->name);
        self::assertSame('Guldsmedgade 3', $first->address);
        self::assertSame('8000', $first->zipCode);
        self::assertSame('Aarhus', $first->city);
        self::assertSame('DK', $first->country);

        self::assertSame('5678', $pickupPoints[1]->id);
    }

    public function testItReturnsAnEmptyListWhenNoServicePointIsNearby(): void
    {
        $servicePoints = $this->createMock(ServicePointsEndpointInterface::class);
        $servicePoints->method('getNearestByAddress')->willReturn(new ServicePointInformationResponse([]));

        self::assertSame([], $this->provider($servicePoints)->findPickupPoints(new Address('Lille Torv 6', '8000', 'Aarhus', 'DK')));
    }

    /**
     * @return iterable<string, array{Address}>
     */
    public static function incompleteAddresses(): iterable
    {
        yield 'no street' => [new Address(null, '8000', 'Aarhus', 'DK')];
        yield 'no street number' => [new Address('Torvet', '8000', 'Aarhus', 'DK')];
        yield 'no postal code' => [new Address('Lille Torv 6', null, 'Aarhus', 'DK')];
        yield 'no city' => [new Address('Lille Torv 6', '8000', null, 'DK')];
        yield 'no country' => [new Address('Lille Torv 6', '8000', 'Aarhus', null)];
    }

    #[DataProvider('incompleteAddresses')]
    public function testItReturnsAnEmptyListForAnIncompleteAddress(Address $address): void
    {
        $servicePoints = $this->createMock(ServicePointsEndpointInterface::class);
        $servicePoints->expects(self::never())->method('getNearestByAddress');

        self::assertSame([], $this->provider($servicePoints)->findPickupPoints($address));
    }

    public function testItFindsASinglePickupPoint(): void
    {
        $servicePoints = $this->createMock(ServicePointsEndpointInterface::class);
        $servicePoints
            ->expects(self::once())
            ->method('getByIds')
            ->with(self::equalTo(ByIdsQuery::create(ids: ['1234'], countryCode: 'DK')))
            ->willReturn(new ServicePointInformationResponse([self::servicePoint('1234', 'Føtex Aarhus')]));

        $pickupPoint = $this->provider($servicePoints)->findPickupPoint('1234', ['country' => 'DK']);

        self::assertInstanceOf(PickupPoint::class, $pickupPoint);
        self::assertSame('post_nord', $pickupPoint->provider);
        self::assertSame('1234', $pickupPoint->id);
        self::assertSame('Føtex Aarhus', $pickupPoint->name);
    }

    public function testItReturnsNullWhenTheServicePointIsNotFound(): void
    {
        $servicePoints = $this->createMock(ServicePointsEndpointInterface::class);
        $servicePoints->method('getByIds')->willReturn(new ServicePointInformationResponse([]));

        self::assertNull($this->provider($servicePoints)->findPickupPoint('does-not-exist', ['country' => 'DK']));
    }

    private function provider(ServicePointsEndpointInterface $servicePoints): PostNordProvider
    {
        $client = $this->createMock(ClientInterface::class);
        $client->method('servicePoints')->willReturn($servicePoints);

        $provider = new PostNordProvider($client);
        $provider->setCode('post_nord');

        return $provider;
    }

    private static function servicePoint(string $id, string $name): ServicePoint
    {
        return new ServicePoint(
            $name,
            $id,
            350,
            new ServicePointAddress('Guldsmedgade', '3', '8000', 'Aarhus', 'DK', null),
        );
    }
}
