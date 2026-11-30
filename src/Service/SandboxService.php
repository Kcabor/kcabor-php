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
    public function advanceDelivery(string $deliveryId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('sandbox/deliveries/'.self::id($deliveryId).'/advance', $params, $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function advanceErrand(string $errandId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('sandbox/errands/'.self::id($errandId).'/advance', $params, $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function advanceRide(string $rideId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('sandbox/rides/'.self::id($rideId).'/advance', $params, $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function advanceBillPurchase(string $purchaseId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('sandbox/bills/purchases/'.self::id($purchaseId).'/advance', $params, $options);
    }

    /**
     * Platforms: move a test connected account to under_review, active, restricted or rejected.
     *
     * @param  array{to: string, requirement?: string|null}  $params
     */
    public function advanceConnectedAccount(string $accountId, array $params): KcaborObject
    {
        return $this->post('sandbox/connected-accounts/'.self::id($accountId).'/advance', $params, ['kcabor_account' => null]);
    }

    /**
     * Platforms: simulate the merchant disconnecting your test account.
     */
    public function deauthorizeConnectedAccountAsMerchant(string $accountId): KcaborObject
    {
        return $this->post('sandbox/connected-accounts/'.self::id($accountId).'/deauthorize-as-merchant', [], ['kcabor_account' => null]);
    }

    /**
     * Platforms: approve a test account's store (the admin step).
     */
    public function approveConnectedAccountStore(string $accountId, string $storeId): KcaborObject
    {
        return $this->post('sandbox/connected-accounts/'.self::id($accountId).'/stores/'.self::id($storeId).'/approve', [], ['kcabor_account' => null]);
    }

    /**
     * Platforms: suspend a test account's store.
     */
    public function suspendConnectedAccountStore(string $accountId, string $storeId): KcaborObject
    {
        return $this->post('sandbox/connected-accounts/'.self::id($accountId).'/stores/'.self::id($storeId).'/suspend', [], ['kcabor_account' => null]);
    }

    /**
     * Simulate a customer order arriving at one of your stores.
     *
     * @param  array<string, mixed>  $params
     */
    public function createStoreOrder(string $storeId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('sandbox/stores/'.self::id($storeId).'/orders', $params, $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function advanceStoreOrder(string $storeId, string $orderId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('sandbox/stores/'.self::id($storeId).'/orders/'.self::id($orderId).'/advance', $params, $options);
    }
}
