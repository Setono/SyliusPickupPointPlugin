<?php

declare(strict_types=1);

namespace Setono\SyliusPickupPointPlugin\Encoder;

use InvalidArgumentException;
use Setono\SyliusPickupPointPlugin\DTO\PickupPoint;
use function sprintf;

/**
 * Encodes a whole {@see PickupPoint} as base64url(JSON) so the chosen point can travel through the
 * page — into the AJAX response and back as the selected radio's value — and be persisted on submit
 * without ever calling the provider again. This is what lets the checkout fetch pickup points
 * asynchronously (the render never blocks on a provider) and still avoids re-resolving the point on
 * submit (which would block again and, for the faker provider, return a different random point).
 *
 * Because the point is not re-resolved, the token is signed: `<base64url(JSON)>.<base64url(HMAC-SHA256)>`,
 * keyed with an application secret. {@see decode()} rejects a token whose signature does not match, so a
 * shopper cannot submit a point of their own making — only one the server encoded, i.e. one a provider
 * returned. The JSON part stays readable (the shop script decodes it to show the chosen point).
 *
 * Mirrors {@see PickupPointIdentifierEncoder}, but carries the full point (name, address, ...) — not just
 * its identifier — because nothing re-fetches the details server-side anymore.
 */
final class PickupPointEncoder implements PickupPointEncoderInterface
{
    private const SEPARATOR = '.';

    public function __construct(
        #[\SensitiveParameter]
        private readonly string $secret,
    ) {
        if ('' === $secret) {
            throw new InvalidArgumentException('The secret signing the pickup point tokens cannot be empty.');
        }
    }

    /**
     * @throws \JsonException if the point cannot be encoded (e.g. it holds a non-UTF-8 string)
     */
    public function encode(PickupPoint $pickupPoint): string
    {
        $payload = self::base64UrlEncode(json_encode($pickupPoint, \JSON_THROW_ON_ERROR));

        return $payload . self::SEPARATOR . $this->sign($payload);
    }

    public function decode(string $value): PickupPoint
    {
        $parts = explode(self::SEPARATOR, $value);
        if (2 !== count($parts)) {
            throw new InvalidArgumentException(sprintf('The pickup point "%s" is not signed.', $value));
        }

        [$payload, $signature] = $parts;
        if (!hash_equals($this->sign($payload), $signature)) {
            throw new InvalidArgumentException(sprintf('The signature of the pickup point "%s" is not valid.', $value));
        }

        $json = base64_decode(strtr($payload, '-_', '+/'), true);
        if (false === $json) {
            throw new InvalidArgumentException(sprintf('The pickup point "%s" is not valid base64.', $value));
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            throw new InvalidArgumentException(sprintf('The pickup point "%s" does not decode to an object.', $value));
        }

        /** @var array<string, mixed> $data */
        $data = $decoded;

        return PickupPoint::fromArray($data);
    }

    private function sign(string $payload): string
    {
        return self::base64UrlEncode(hash_hmac('sha256', $payload, $this->secret, true));
    }

    /**
     * base64url (RFC 4648 §5): base64-encode, then make it URL- and form-safe by swapping the two
     * non-safe characters (`+` -> `-`, `/` -> `_`) and dropping the `=` padding. `decode()` reverses it.
     */
    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
