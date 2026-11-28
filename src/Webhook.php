<?php

declare(strict_types=1);

namespace Kcabor;

use Kcabor\Exception\SignatureVerificationException;

/**
 * Verify Kcabor webhooks.
 *
 * Kcabor-Signature: t=<unix seconds>,v1=<hex HMAC-SHA256 of "<t>.<raw body>" keyed with the endpoint secret (whsec_...)>.
 * Pass the RAW request body (file_get_contents('php://input')), never re-encoded JSON.
 *
 *   $event = Kcabor\Webhook::constructEvent($rawBody, $_SERVER['HTTP_KCABOR_SIGNATURE'] ?? '', $secret);
 *   if ($event->type === 'delivery.delivered') { ... }
 */
final class Webhook
{
    public const SIGNATURE_HEADER = 'Kcabor-Signature';

    public const DEFAULT_TOLERANCE = 300;

    /**
     * @throws SignatureVerificationException
     */
    public static function verifySignature(string $payload, string $header, string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): void
    {
        if ($secret === '') {
            throw new SignatureVerificationException('No webhook signing secret was given.');
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$name, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($name === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($name === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === []) {
            throw new SignatureVerificationException('The Kcabor-Signature header is missing or malformed.');
        }

        if ($tolerance > 0 && abs(($now ?? time()) - $timestamp) > $tolerance) {
            throw new SignatureVerificationException('The webhook timestamp is outside the tolerance window.');
        }

        $expected = self::sign($payload, $secret, $timestamp);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, strtolower($signature))) {
                return;
            }
        }

        throw new SignatureVerificationException('No signature matches the payload.');
    }

    public static function isValid(string $payload, string $header, string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): bool
    {
        try {
            self::verifySignature($payload, $header, $secret, $tolerance, $now);

            return true;
        } catch (SignatureVerificationException) {
            return false;
        }
    }

    /**
     * Verify, then decode the event ({id, object: "event", type, api_version, created_at, environment, data: {object, ...}}).
     *
     * @throws SignatureVerificationException
     */
    public static function constructEvent(string $payload, string $header, string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): KcaborObject
    {
        self::verifySignature($payload, $header, $secret, $tolerance, $now);

        $event = json_decode($payload, true);
        if (! is_array($event) || ! isset($event['type'])) {
            throw new SignatureVerificationException('The webhook body is not a Kcabor event.');
        }

        return new KcaborObject($event);
    }

    public static function sign(string $payload, string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
    }

    /** Build a header, for your own tests. */
    public static function header(string $payload, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        return 't='.$timestamp.',v1='.self::sign($payload, $secret, $timestamp);
    }
}
