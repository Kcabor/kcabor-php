<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\KcaborObject;

/**
 * Sandbox simulator (test keys only): move test objects to their next status, or to a chosen one.
 */
final class SandboxService extends AbstractService
{
    /**
     * @param  array{status?: string, reason?: string, failure_code?: string}  $params
     */
    public function advanceDelivery(string $deliveryId, array $params = []): KcaborObject
    {
        return $this->post('sandbox/deliveries/'.self::id($deliveryId).'/advance', $params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function advanceErrand(string $errandId, array $params = []): KcaborObject
    {
        return $this->post('sandbox/errands/'.self::id($errandId).'/advance', $params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function advanceRide(string $rideId, array $params = []): KcaborObject
    {
        return $this->post('sandbox/rides/'.self::id($rideId).'/advance', $params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function advanceBillPurchase(string $purchaseId, array $params = []): KcaborObject
    {
        return $this->post('sandbox/bills/purchases/'.self::id($purchaseId).'/advance', $params);
    }

    /**
     * Simulate a customer order arriving at one of your stores.
     *
     * @param  array<string, mixed>  $params
     */
    public function createStoreOrder(string $storeId, array $params = []): KcaborObject
    {
        return $this->post('sandbox/stores/'.self::id($storeId).'/orders', $params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function advanceStoreOrder(string $storeId, string $orderId, array $params = []): KcaborObject
    {
        return $this->post('sandbox/stores/'.self::id($storeId).'/orders/'.self::id($orderId).'/advance', $params);
    }
}
