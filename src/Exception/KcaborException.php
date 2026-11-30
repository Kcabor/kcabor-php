<?php

declare(strict_types=1);

namespace Kcabor\Exception;

use RuntimeException;
use Throwable;

/**
 * Base class for every error the SDK throws.
 *
 * API errors carry the fields of the error envelope:
 * {"error": {"type", "code", "message", "param", "request_id"}}.
 */
class KcaborException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $error  The decoded "error" object, including any extra keys.
     * @param  array<string, list<string>>  $headers
     */
    public function __construct(
        string $message,
        public readonly ?string $type = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $param = null,
        public readonly ?string $requestId = null,
        public readonly ?int $httpStatus = null,
        public readonly array $error = [],
        public readonly array $headers = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus ?? 0, $previous);
    }

    /**
     * Build the right subclass for an error envelope.
     *
     * @param  array<string, mixed>  $error
     * @param  array<string, list<string>>  $headers
     */
    public static function fromResponse(int $status, array $error, array $headers = []): self
    {
        $type = isset($error['type']) ? (string) $error['type'] : null;
        $class = match ($type) {
            'authentication_error' => AuthenticationException::class,
            'permission_error' => PermissionException::class,
            'idempotency_error' => IdempotencyException::class,
            'billing_error' => BillingException::class,
            'rate_limit_error' => RateLimitException::class,
            'invalid_request_error' => InvalidRequestException::class,
            'api_error' => ApiErrorException::class,
            default => match (true) {
                $status === 401 => AuthenticationException::class,
                $status === 403 => PermissionException::class,
                $status === 402 => BillingException::class,
                $status === 429 => RateLimitException::class,
                $status >= 500 => ApiErrorException::class,
                default => InvalidRequestException::class,
            },
        };

        if ($class === PermissionException::class && in_array($error['code'] ?? null, ConnectAccountException::CODES, true)) {
            $class = ConnectAccountException::class;
        }

        $requestId = $error['request_id'] ?? ($headers['X-Request-Id'][0] ?? $headers['x-request-id'][0] ?? null);

        return new $class(
            (string) ($error['message'] ?? 'Kcabor API error (HTTP '.$status.')'),
            $type,
            isset($error['code']) ? (string) $error['code'] : null,
            isset($error['param']) ? (string) $error['param'] : null,
            $requestId !== null ? (string) $requestId : null,
            $status,
            $error,
            $headers,
        );
    }
}
