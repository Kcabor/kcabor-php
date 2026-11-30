<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Orders customers placed at a linked store: accept, reject, ready, cancel, adjust. Scope orders:read / orders:write.
 */
final class StoreOrderService extends AbstractService
{
    /**
     * @param  array<string, mixed>  $params  limit, starting_after, status...
     */
    public function all(string $storeId, array $params = [], array $options = []): Collection
    {
        return $this->list('stores/'.self::id($storeId).'/orders', $params, $options);
    }

    public function retrieve(string $storeId, string $orderId, array $options = []): KcaborObject
    {
        return $this->get($this->path($storeId, $orderId), [], $options);
    }

    public function adjustments(string $storeId, string $orderId, array $options = []): Collection
    {
        return $this->list($this->path($storeId, $orderId).'/adjustments', [], $options);
    }

    /**
     * @param  array{prep_minutes?: int}  $params
     */
    public function accept(string $storeId, string $orderId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post($this->path($storeId, $orderId).'/accept', $params, $options);
    }

    /**
     * @param  array{reason: string}  $params
     */
    public function reject(string $storeId, string $orderId, array $params, array $options = []): KcaborObject
    {
        return $this->post($this->path($storeId, $orderId).'/reject', $params, $options);
    }

    public function ready(string $storeId, string $orderId, array $options = []): KcaborObject
    {
        return $this->post($this->path($storeId, $orderId).'/ready', [], $options);
    }

    /**
     * @param  array{reason: string}  $params
     */
    public function cancel(string $storeId, string $orderId, array $params, array $options = []): KcaborObject
    {
        return $this->post($this->path($storeId, $orderId).'/cancel', $params, $options);
    }

    /**
     * Remove, reduce or substitute items; any refund goes back to the customer. Idempotency-Key required (sent automatically).
     *
     * @param  array<string, mixed>  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function adjust(string $storeId, string $orderId, array $params, array $options = []): KcaborObject
    {
        return $this->post($this->path($storeId, $orderId).'/adjust', $params, $options);
    }

    private function path(string $storeId, string $orderId): string
    {
        return 'stores/'.self::id($storeId).'/orders/'.self::id($orderId);
    }
}
