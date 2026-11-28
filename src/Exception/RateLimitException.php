<?php

declare(strict_types=1);

namespace Kcabor\Exception;

/**
 * Too many requests (429). The SDK already retried; retryAfter() says how long to wait.
 */
class RateLimitException extends KcaborException
{
    public function retryAfter(): ?int
    {
        $value = $this->headers['Retry-After'][0] ?? $this->headers['retry-after'][0] ?? null;

        return $value !== null && is_numeric($value) ? (int) $value : null;
    }
}
