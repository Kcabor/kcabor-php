<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\KcaborObject;

/**
 * Delivery quotes: server-priced, single use, expire at expires_at. Scope deliveries:write / deliveries:read.
 */
final class DeliveryQuoteService extends AbstractService
{
    /**
     * @param  array{pickup: array<string, mixed>, dropoffs: list<array<string, mixed>>, package?: array<string, mixed>, delivery_method?: string, scheduled_for?: string, cash_on_delivery?: array{amount: int}}  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function create(array $params, array $options = []): KcaborObject
    {
        return $this->post('delivery-quotes', $params, $options);
    }

    public function retrieve(string $quoteId, array $options = []): KcaborObject
    {
        return $this->get('delivery-quotes/'.self::id($quoteId), [], $options);
    }
}
