<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\HttpTransport;
use Kcabor\KcaborObject;

/**
 * Shared helpers for resource services. Every write method takes $options:
 * ['idempotency_key' => '...'] to set your own key (null to send none), ['headers' => [...]] for extra headers.
 */
abstract class AbstractService
{
    public function __construct(protected readonly HttpTransport $transport) {}

    /**
     * @param  array<string, mixed>  $query
     */
    protected function get(string $path, array $query = []): KcaborObject
    {
        return self::object($this->transport->request('GET', $path, $query));
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array{idempotency_key?: string|null, headers?: array<string, string>}  $options
     */
    protected function post(string $path, array $body = [], array $options = []): KcaborObject
    {
        return self::object($this->transport->request('POST', $path, null, $body, $options));
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array{headers?: array<string, string>}  $options
     */
    protected function patch(string $path, array $body = [], array $options = []): KcaborObject
    {
        return self::object($this->transport->request('PATCH', $path, null, $body, $options));
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array{headers?: array<string, string>}  $options
     */
    protected function put(string $path, array $body = [], array $options = []): KcaborObject
    {
        return self::object($this->transport->request('PUT', $path, null, $body, $options));
    }

    protected function delete(string $path): KcaborObject
    {
        return self::object($this->transport->request('DELETE', $path));
    }

    /**
     * @param  array<string, mixed>  $query
     */
    protected function list(string $path, array $query = []): Collection
    {
        $response = $this->transport->request('GET', $path, $query);
        $body = $response['body'];
        $items = array_map(
            static fn ($item) => is_array($item) ? new KcaborObject($item) : new KcaborObject(['value' => $item]),
            array_values(is_array($body['data'] ?? null) ? $body['data'] : []),
        );

        return new Collection($items, (array) ($body['meta'] ?? []), fn (array $next) => $this->list($path, $next), $query);
    }

    protected static function id(string $id): string
    {
        return rawurlencode($id);
    }

    /**
     * @param  array{body: array<string, mixed>}  $response
     */
    private static function object(array $response): KcaborObject
    {
        $body = $response['body'];
        $data = $body['data'] ?? $body;

        return new KcaborObject(is_array($data) ? $data : ['value' => $data], (array) ($body['meta'] ?? []));
    }
}
