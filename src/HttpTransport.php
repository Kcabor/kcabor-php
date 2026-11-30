<?php

declare(strict_types=1);

namespace Kcabor;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use Kcabor\Exception\ApiConnectionException;
use Kcabor\Exception\KcaborException;
use Psr\Http\Message\ResponseInterface;

/**
 * Sends requests: Bearer auth, JSON, retries with backoff (429 / 5xx / network, honouring Retry-After),
 * and an automatic Idempotency-Key on every POST that is reused across retries.
 *
 * @internal Use KcaborClient or CustomerClient.
 */
final class HttpTransport
{
    public const VERSION = '1.1.0';

    public const DEFAULT_BASE_URL = 'https://api.kcabor.com/v1';

    private const RETRYABLE_STATUSES = [429, 500, 502, 503, 504];

    private ClientInterface $http;

    private string $baseUrl;

    private int $maxRetries;

    private float $maxRetryDelay;

    /** @var callable(float): void */
    private $sleep;

    /** The connected account (acct_...) every request acts for, or null (Kcabor Connect platforms). */
    private ?string $account = null;

    /**
     * @param  array{base_url?: string, timeout?: float, connect_timeout?: float, max_retries?: int, max_retry_delay?: float, http_client?: ClientInterface, handler?: callable|HandlerStack, sleep?: callable(float): void, user_agent?: string, headers?: array<string, string>, kcabor_account?: string|null}  $options
     */
    public function __construct(private readonly string $token, private readonly array $options = [])
    {
        $this->baseUrl = rtrim($options['base_url'] ?? self::DEFAULT_BASE_URL, '/');
        $this->account = self::assertAccount($options['kcabor_account'] ?? null);
        $this->maxRetries = max(0, (int) ($options['max_retries'] ?? 2));
        $this->maxRetryDelay = (float) ($options['max_retry_delay'] ?? 30.0);
        $this->sleep = $options['sleep'] ?? static function (float $seconds): void {
            usleep((int) round($seconds * 1_000_000));
        };
        $this->http = $options['http_client'] ?? new GuzzleClient(array_filter([
            'timeout' => (float) ($options['timeout'] ?? 30.0),
            'connect_timeout' => (float) ($options['connect_timeout'] ?? 10.0),
            'http_errors' => false,
            'allow_redirects' => false,
            'handler' => $options['handler'] ?? null,
        ], static fn ($value) => $value !== null));
    }

    /**
     * A copy of this transport that acts for a connected account (null: for the platform itself).
     */
    public function forAccount(?string $account): self
    {
        $copy = clone $this;
        $copy->account = self::assertAccount($account);

        return $copy;
    }

    public function account(): ?string
    {
        return $this->account;
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * @param  array<string, mixed>|null  $query
     * @param  array<string, mixed>|null  $body
     * @param  array{idempotency_key?: string|null, headers?: array<string, string>, kcabor_account?: string|null}  $requestOptions
     * @return array{status: int, body: array<string, mixed>, headers: array<string, list<string>>}
     */
    public function request(string $method, string $path, ?array $query = null, ?array $body = null, array $requestOptions = []): array
    {
        $method = strtoupper($method);
        $url = str_starts_with($path, 'http') ? $path : $this->baseUrl.'/'.ltrim($path, '/');

        if ($query) {
            $query = array_filter($query, static fn ($value) => $value !== null);
            if ($query !== []) {
                $url .= (str_contains($url, '?') ? '&' : '?').http_build_query(self::normaliseQuery($query), '', '&', PHP_QUERY_RFC3986);
            }
        }

        $headers = [
            'Authorization' => 'Bearer '.$this->token,
            'Accept' => 'application/json',
            'User-Agent' => trim('kcabor-php/'.self::VERSION.' PHP/'.PHP_VERSION.' '.($this->options['user_agent'] ?? '')),
        ] + ($this->options['headers'] ?? []);

        $account = array_key_exists('kcabor_account', $requestOptions) ? self::assertAccount($requestOptions['kcabor_account']) : $this->account;
        if ($account !== null) {
            $headers['Kcabor-Account'] = $account;
        }

        if ($method === 'POST') {
            $key = array_key_exists('idempotency_key', $requestOptions) ? $requestOptions['idempotency_key'] : self::uuid();
            if ($key !== null && $key !== '') {
                $headers['Idempotency-Key'] = $key;
            }
        }

        $payload = null;
        if ($body !== null || in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            $headers['Content-Type'] = 'application/json';
            $payload = json_encode($body === null || $body === [] ? new \stdClass : $body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        }

        $headers = ($requestOptions['headers'] ?? []) + $headers;

        $attempt = 0;
        while (true) {
            try {
                $response = $this->http->send(new Request($method, $url, $headers, $payload), ['http_errors' => false]);
            } catch (ConnectException $e) {
                if ($attempt < $this->maxRetries) {
                    ($this->sleep)($this->backoff($attempt++, null));

                    continue;
                }

                throw new ApiConnectionException('Could not reach the Kcabor API: '.$e->getMessage(), previous: $e);
            } catch (GuzzleException $e) {
                throw new ApiConnectionException('Kcabor API request failed: '.$e->getMessage(), previous: $e);
            }

            $status = $response->getStatusCode();

            if (in_array($status, self::RETRYABLE_STATUSES, true) && $attempt < $this->maxRetries) {
                ($this->sleep)($this->backoff($attempt++, $response));

                continue;
            }

            return $this->decode($response);
        }
    }

    /**
     * @return array{status: int, body: array<string, mixed>, headers: array<string, list<string>>}
     */
    private function decode(ResponseInterface $response): array
    {
        $status = $response->getStatusCode();
        $headers = $response->getHeaders();
        $raw = (string) $response->getBody();
        $decoded = $raw === '' ? [] : json_decode($raw, true);

        if (! is_array($decoded)) {
            if ($status >= 400) {
                throw KcaborException::fromResponse($status, ['message' => 'Unexpected non-JSON response (HTTP '.$status.').'], $headers);
            }
            $decoded = [];
        }

        if ($status >= 400) {
            throw KcaborException::fromResponse($status, is_array($decoded['error'] ?? null) ? $decoded['error'] : [], $headers);
        }

        return ['status' => $status, 'body' => $decoded, 'headers' => $headers];
    }

    private function backoff(int $attempt, ?ResponseInterface $response): float
    {
        $retryAfter = $response?->getHeaderLine('Retry-After');
        if ($retryAfter !== null && $retryAfter !== '' && is_numeric($retryAfter)) {
            return min($this->maxRetryDelay, max(0.0, (float) $retryAfter));
        }

        $base = min(8.0, 0.5 * (2 ** $attempt));

        return min($this->maxRetryDelay, $base / 2 + (mt_rand() / mt_getrandmax()) * ($base / 2));
    }

    /**
     * Booleans become 1/0, which the API's boolean filters accept.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private static function normaliseQuery(array $query): array
    {
        return array_map(static fn ($value) => is_bool($value) ? ($value ? '1' : '0') : $value, $query);
    }

    /**
     * @throws \InvalidArgumentException when it is not a connected account id.
     */
    private static function assertAccount(?string $account): ?string
    {
        if ($account === null || $account === '') {
            return null;
        }

        if (! preg_match('/^acct_[A-Za-z0-9]+$/', $account)) {
            throw new \InvalidArgumentException('A connected account id looks like acct_... (got "'.$account.'").');
        }

        return $account;
    }

    public static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
