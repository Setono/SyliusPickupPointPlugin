<?php

declare(strict_types=1);

namespace Setono\SyliusPickupPointPlugin\Encoder;

use Setono\SyliusPickupPointPlugin\DTO\PickupPoint;

interface PickupPointEncoderInterface
{
    /**
     * Encodes a full pickup point into an opaque, transport-safe token.
     *
     * @throws \JsonException if the point cannot be encoded (e.g. it holds a non-UTF-8 string)
     */
    public function encode(PickupPoint $pickupPoint): string;

    /**
     * Reverses {@see encode()}, accepting only a token this encoder produced: the checkout persists the decoded
     * point without asking the provider again, so a token a shopper made up must not decode.
     *
     * @throws \InvalidArgumentException if the token is malformed or was not produced by this encoder
     */
    public function decode(string $value): PickupPoint;
}
