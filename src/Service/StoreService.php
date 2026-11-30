<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Merchant API: the stores your business has linked. Scopes stores:read/write, finance:read.
 * Catalogue and orders have their own services ($kcabor->catalogue, $kcabor->storeOrders).
 */
final class StoreService extends AbstractService
{
    public function all(array $options = []): Collection
    {
        return $this->list('stores', [], $options);
    }

    public function retrieve(string $storeId, array $options = []): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId), [], $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function update(string $storeId, array $params, array $options = []): KcaborObject
    {
        return $this->patch('stores/'.self::id($storeId), $params, $options);
    }

    public function hours(string $storeId, array $options = []): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId).'/hours', [], $options);
    }

    /**
     * @param  array<string, mixed>  $params  The full weekly schedule.
     */
    public function updateHours(string $storeId, array $params, array $options = []): KcaborObject
    {
        return $this->put('stores/'.self::id($storeId).'/hours', $params, $options);
    }

    public function open(string $storeId, array $options = []): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/open', [], $options);
    }

    public function close(string $storeId, array $options = []): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/close', [], $options);
    }

    /**
     * @param  array{until?: string, reason?: string}  $params
     */
    public function pause(string $storeId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/pause', $params, $options);
    }

    public function resume(string $storeId, array $options = []): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/resume', [], $options);
    }

    /**
     * @param  array<string, mixed>  $params  from, to...
     */
    public function earnings(string $storeId, array $params = [], array $options = []): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId).'/earnings', $params, $options);
    }

    public function balance(string $storeId, array $options = []): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId).'/balance', [], $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function payouts(string $storeId, array $params = [], array $options = []): Collection
    {
        return $this->list('stores/'.self::id($storeId).'/payouts', $params, $options);
    }
}
