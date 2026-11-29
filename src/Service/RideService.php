<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Rides for business: quote, book, track, cancel, tip, rate and receipt. Scope rides:write / rides:read.
 */
final class RideService extends AbstractService
{
    public function vehicleTypes(): Collection
    {
        return $this->list('vehicle-types');
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function createQuote(array $params, array $options = []): KcaborObject
    {
        return $this->post('ride-quotes', $params, $options);
    }

    public function retrieveQuote(string $quoteId): KcaborObject
    {
        return $this->get('ride-quotes/'.self::id($quoteId));
    }

    /**
     * @param  array<string, mixed>  $params  quote_id, passenger, reference, metadata...
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function create(array $params, array $options = []): KcaborObject
    {
        return $this->post('rides', $params, $options);
    }

    public function retrieve(string $rideId): KcaborObject
    {
        return $this->get('rides/'.self::id($rideId));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function all(array $params = []): Collection
    {
        return $this->list('rides', $params);
    }

    /**
     * @param  array{reason?: string}  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function cancel(string $rideId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('rides/'.self::id($rideId).'/cancel', $params, $options);
    }

    public function events(string $rideId): Collection
    {
        return $this->list('rides/'.self::id($rideId).'/events');
    }

    public function location(string $rideId): KcaborObject
    {
        return $this->get('rides/'.self::id($rideId).'/location');
    }

    /**
     * Tip the driver of a completed ride, once.
     *
     * @param  array{amount: int}  $params  Tip in kobo.
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function tip(string $rideId, array $params, array $options = []): KcaborObject
    {
        return $this->post('rides/'.self::id($rideId).'/tip', $params, $options);
    }

    /**
     * Rate the driver of a completed ride, once.
     *
     * @param  array{rating: int, comment?: string}  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function rate(string $rideId, array $params, array $options = []): KcaborObject
    {
        return $this->post('rides/'.self::id($rideId).'/rating', $params, $options);
    }

    /**
     * Amounts and a one-hour signed link to the PDF receipt of a completed, settled ride.
     */
    public function receipt(string $rideId): KcaborObject
    {
        return $this->get('rides/'.self::id($rideId).'/receipt');
    }
}
