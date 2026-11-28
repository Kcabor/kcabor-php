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
    public function balance(): KcaborObject
    {
        return $this->get('billing/balance');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function transactions(array $params = []): Collection
    {
        return $this->list('billing/transactions', $params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function invoices(array $params = []): Collection
    {
        return $this->list('billing/invoices', $params);
    }

    public function invoice(string $invoiceId): KcaborObject
    {
        return $this->get('billing/invoices/'.self::id($invoiceId));
    }
}
