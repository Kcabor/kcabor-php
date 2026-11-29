<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Bills and VTU (airtime, data, electricity, TV). Scope bills:write / bills:read.
 */
final class BillService extends AbstractService
{
    /**
     * @param  array<string, mixed>  $params  category filter...
     */
    public function services(array $params = []): Collection
    {
        return $this->list('bills/services', $params);
    }

    public function plans(string $serviceId): Collection
    {
        return $this->list('bills/services/'.self::id($serviceId).'/plans');
    }

    /**
     * Check a meter, smartcard or phone number before buying.
     *
     * @param  array<string, mixed>  $params
     */
    public function validateCustomer(array $params): KcaborObject
    {
        return $this->post('bills/validate', $params);
    }

    /**
     * @param  array<string, mixed>  $params  service_id, customer, amount (kobo) or plan_id, reference...
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function purchase(array $params, array $options = []): KcaborObject
    {
        return $this->post('bills/purchases', $params, $options);
    }

    public function retrievePurchase(string $purchaseId): KcaborObject
    {
        return $this->get('bills/purchases/'.self::id($purchaseId));
    }

    /**
     * Ask the provider about a pending live purchase now (once per cooldown; a finished purchase is returned as it is).
     *
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function requery(string $purchaseId, array $options = []): KcaborObject
    {
        return $this->post('bills/purchases/'.self::id($purchaseId).'/requery', [], $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function purchases(array $params = []): Collection
    {
        return $this->list('bills/purchases', $params);
    }
}
