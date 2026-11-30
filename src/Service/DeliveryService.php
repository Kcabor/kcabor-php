<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Deliveries: book a quote, track, cancel, redeliver, return to sender, tip. Money-moving calls need an
 * Idempotency-Key; the SDK sends one automatically. Pass your own (for example your order id) so retries
 * from another process are safe too.
 */
final class DeliveryService extends AbstractService
{
    /**
     * @param  array{quote_id: string, reference?: string, max_price?: int, notes?: string, pickup?: array<string, mixed>, dropoffs?: list<array<string, mixed>>, proof?: array{pin?: bool, photo?: bool}, metadata?: array<string, string>, sandbox?: array{auto_advance?: bool}}  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function create(array $params, array $options = []): KcaborObject
    {
        return $this->post('deliveries', $params, $options);
    }

    public function retrieve(string $deliveryId, array $options = []): KcaborObject
    {
        return $this->get('deliveries/'.self::id($deliveryId), [], $options);
    }

    /**
     * @param  array{limit?: int, starting_after?: string, status?: string, reference?: string, created_from?: string, created_to?: string}  $params
     */
    public function all(array $params = [], array $options = []): Collection
    {
        return $this->list('deliveries', $params, $options);
    }

    /**
     * @param  array{reason?: string}  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function cancel(string $deliveryId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('deliveries/'.self::id($deliveryId).'/cancel', $params, $options);
    }

    /**
     * Book a failed delivery again (only while the package is at the pickup).
     *
     * @param  array<string, mixed>  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function redeliver(string $deliveryId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('deliveries/'.self::id($deliveryId).'/redeliver', $params, $options);
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function returnToSender(string $deliveryId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('deliveries/'.self::id($deliveryId).'/return', $params, $options);
    }

    /**
     * @param  array{amount: int}  $params  Tip in kobo.
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function tip(string $deliveryId, array $params, array $options = []): KcaborObject
    {
        return $this->post('deliveries/'.self::id($deliveryId).'/tip', $params, $options);
    }

    public function events(string $deliveryId, array $options = []): Collection
    {
        return $this->list('deliveries/'.self::id($deliveryId).'/events', [], $options);
    }

    public function location(string $deliveryId, array $options = []): KcaborObject
    {
        return $this->get('deliveries/'.self::id($deliveryId).'/location', [], $options);
    }

    public function proof(string $deliveryId, array $options = []): KcaborObject
    {
        return $this->get('deliveries/'.self::id($deliveryId).'/proof', [], $options);
    }
}
