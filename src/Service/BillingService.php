<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Wallet balance, ledger and monthly invoices. Scope billing:read.
 */
final class BillingService extends AbstractService
{
    public function balance(array $options = []): KcaborObject
    {
        return $this->get('billing/balance', [], $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function transactions(array $params = [], array $options = []): Collection
    {
        return $this->list('billing/transactions', $params, $options);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function invoices(array $params = [], array $options = []): Collection
    {
        return $this->list('billing/invoices', $params, $options);
    }

    public function invoice(string $invoiceId, array $options = []): KcaborObject
    {
        return $this->get('billing/invoices/'.self::id($invoiceId), [], $options);
    }
}
