<?php

declare(strict_types=1);

namespace Setono\SyliusPickupPointPlugin\Tests\Unit\Encoder;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Setono\SyliusPickupPointPlugin\DTO\PickupPoint;
use Setono\SyliusPickupPointPlugin\Encoder\PickupPointEncoder;

final class PickupPointEncoderTest extends TestCase
{
    private PickupPointEncoder $encoder;

    protected function setUp(): void
    {
        $this->encoder = new PickupPointEncoder('secret');
    }

    public function testItRoundTripsAFullPickupPoint(): void
    {
        $pickupPoint = new PickupPoint();
        $pickupPoint->provider = 'faker';
        $pickupPoint->id = '0';
        $pickupPoint->name = 'Post office #0';
        $pickupPoint->address = 'Main Street 1';
        $pickupPoint->zipCode = '9000';
        $pickupPoint->city = 'Aalborg';
        $pickupPoint->country = 'DK';
        $pickupPoint->latitude = '57.0488';
        $pickupPoint->longitude = '9.9217';
        $pickupPoint->metadata = ['warehouse' => '42'];

        self::assertEquals($pickupPoint, $this->encoder->decode($this->encoder->encode($pickupPoint)));
    }

    public function testItProducesAUrlSafeTokenEvenForNonAsciiData(): void
    {
        $pickupPoint = new PickupPoint();
        $pickupPoint->name = 'Æøå Pakkeshop café';

        self::assertSame(1, preg_match('/^[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+$/', $this->encoder->encode($pickupPoint)));
    }

    public function testItThrowsEncodingANonUtf8String(): void
    {
        $pickupPoint = new PickupPoint();
        $pickupPoint->name = "\xFF"; // not valid UTF-8, so json_encode cannot serialize it

        $this->expectException(\JsonException::class);

        $this->encoder->encode($pickupPoint);
    }

    public function testItThrowsDecodingInvalidBase64(): void
    {
        $payload = '!!! not base64 !!!';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('is not valid base64');

        $this->encoder->decode($payload . '.' . self::base64Url(hash_hmac('sha256', $payload, 'secret', true)));
    }

    public function testItThrowsDecodingATokenThatIsNotAnObject(): void
    {
        $payload = self::base64Url('123');

        $this->expectException(InvalidArgumentException::class);

        $this->encoder->decode($payload . '.' . self::base64Url(hash_hmac('sha256', $payload, 'secret', true)));
    }

    public function testItRejectsAnUnsignedToken(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('is not signed');

        $this->encoder->decode(self::base64Url('{"provider":"faker","id":"0"}'));
    }

    public function testItRejectsAPointTheShopperMadeUp(): void
    {
        $pickupPoint = new PickupPoint();
        $pickupPoint->provider = 'faker';
        $pickupPoint->id = '0';
        $pickupPoint->name = 'Post office #0';

        [, $signature] = explode('.', $this->encoder->encode($pickupPoint));
        $forgedPayload = self::base64Url('{"provider":"faker","id":"0","name":"My home","address":"1 Any street"}');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('signature');

        $this->encoder->decode($forgedPayload . '.' . $signature);
    }

    public function testItRejectsATokenSignedWithAnotherSecret(): void
    {
        $pickupPoint = new PickupPoint();
        $pickupPoint->provider = 'faker';
        $pickupPoint->id = '0';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('signature');

        $this->encoder->decode((new PickupPointEncoder('another secret'))->encode($pickupPoint));
    }

    public function testItRequiresASecret(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PickupPointEncoder('');
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
