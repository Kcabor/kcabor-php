<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Customer Ordering API (/v1/customer/*), called with a customer's OAuth access token (kc_test_oat_ / kc_live_oat_).
 */
final class CustomerService extends AbstractService
{
    /** The app, scopes and spending limits of this connection. */
    public function connection(): KcaborObject
    {
        return $this->get('customer/connection');
    }

    /** Scope profile:read. */
    public function profile(): KcaborObject
    {
        return $this->get('customer/profile');
    }

    /** Scope addresses:read. */
    public function addresses(): Collection
    {
        return $this->list('customer/addresses');
    }

    /**
     * Scope catalogue:read.
     *
     * @param  array{address_id?: int|string, lat?: float, lng?: float, q?: string, type?: string, limit?: int}  $params
     */
    public function stores(array $params = []): Collection
    {
        return $this->list('customer/stores', $params);
    }

    /**
     * @param  array{q?: string, limit?: int}  $params
     */
    public function menu(string $storeId, array $params = []): Collection
    {
        return $this->list('customer/stores/'.self::id($storeId).'/menu', $params);
    }

    /**
     * Price a cart (single use quote). Scope orders:write.
     *
     * @param  array<string, mixed>  $params  store_id, items, address_id, payment_method...
     */
    public function createQuote(array $params): KcaborObject
    {
        return $this->post('customer/quotes', $params);
    }

    public function retrieveQuote(string $quoteId): KcaborObject
    {
        return $this->get('customer/quotes/'.self::id($quoteId));
    }

    /**
     * Place an order from a quote. Idempotency-Key required (sent automatically). Card orders return payment_url;
     * wallet and cash orders may return requires_confirmation with a confirmation link for the customer.
     *
     * @param  array<string, mixed>  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function placeOrder(array $params, array $options = []): KcaborObject
    {
        return $this->post('customer/orders', $params, $options);
    }

    /**
     * @param  array{limit?: int, starting_after?: string}  $params
     */
    public function orders(array $params = []): Collection
    {
        return $this->list('customer/orders', $params);
    }

    public function retrieveOrder(string $orderId): KcaborObject
    {
        return $this->get('customer/orders/'.self::id($orderId));
    }

    public function confirmationLink(string $orderId): KcaborObject
    {
        return $this->post('customer/orders/'.self::id($orderId).'/confirmation-link');
    }

    /**
     * @param  array{reason?: string}  $params
     */
    public function cancelOrder(string $orderId, array $params = []): KcaborObject
    {
        return $this->post('customer/orders/'.self::id($orderId).'/cancel', $params);
    }

    public function reorder(string $orderId): KcaborObject
    {
        return $this->post('customer/orders/'.self::id($orderId).'/reorder');
    }

    /**
     * Test tokens only.
     *
     * @param  array{status?: string}  $params
     */
    public function advanceSandboxOrder(string $orderId, array $params = []): KcaborObject
    {
        return $this->post('customer/sandbox/orders/'.self::id($orderId).'/advance', $params);
    }
}
