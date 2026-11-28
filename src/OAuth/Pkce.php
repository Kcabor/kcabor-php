<?php

declare(strict_types=1);

namespace Kcabor\OAuth;

/**
 * PKCE (RFC 7636), S256 only: Kcabor refuses the plain method.
 */
final class Pkce
{
    private function __construct(public readonly string $verifier, public readonly string $challenge) {}

    public static function generate(int $bytes = 48): self
    {
        $verifier = self::base64Url(random_bytes(max(32, min(96, $bytes))));

        return new self($verifier, self::challenge($verifier));
    }

    public static function challenge(string $verifier): string
    {
        return self::base64Url(hash('sha256', $verifier, true));
    }

    public static function state(): string
    {
        return self::base64Url(random_bytes(24));
    }

    private static function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
