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
    public function all(): Collection
    {
        return $this->list('stores');
    }

    public function retrieve(string $storeId): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function update(string $storeId, array $params): KcaborObject
    {
        return $this->patch('stores/'.self::id($storeId), $params);
    }

    public function hours(string $storeId): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId).'/hours');
    }

    /**
     * @param  array<string, mixed>  $params  The full weekly schedule.
     */
    public function updateHours(string $storeId, array $params): KcaborObject
    {
        return $this->put('stores/'.self::id($storeId).'/hours', $params);
    }

    public function open(string $storeId): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/open');
    }

    public function close(string $storeId): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/close');
    }

    /**
     * @param  array{until?: string, reason?: string}  $params
     */
    public function pause(string $storeId, array $params = []): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/pause', $params);
    }

    public function resume(string $storeId): KcaborObject
    {
        return $this->post('stores/'.self::id($storeId).'/resume');
    }

    /**
     * @param  array<string, mixed>  $params  from, to...
     */
    public function earnings(string $storeId, array $params = []): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId).'/earnings', $params);
    }

    public function balance(string $storeId): KcaborObject
    {
        return $this->get('stores/'.self::id($storeId).'/balance');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function payouts(string $storeId, array $params = []): Collection
    {
        return $this->list('stores/'.self::id($storeId).'/payouts', $params);
    }
}
