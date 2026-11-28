<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Errands: quote, book, track, approve or dispute an overspend. Scope errands:write / errands:read.
 */
final class ErrandService extends AbstractService
{
    public function types(): Collection
    {
        return $this->list('errand-types');
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function createQuote(array $params, array $options = []): KcaborObject
    {
        return $this->post('errand-quotes', $params, $options);
    }

    public function retrieveQuote(string $quoteId): KcaborObject
    {
        return $this->get('errand-quotes/'.self::id($quoteId));
    }

    /**
     * @param  array<string, mixed>  $params  quote_id, reference, metadata...
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function create(array $params, array $options = []): KcaborObject
    {
        return $this->post('errands', $params, $options);
    }

    public function retrieve(string $errandId): KcaborObject
    {
        return $this->get('errands/'.self::id($errandId));
    }

    /**
     * @param  array<string, mixed>  $params  limit, starting_after, status, reference...
     */
    public function all(array $params = []): Collection
    {
        return $this->list('errands', $params);
    }

    /**
     * @param  array{reason?: string}  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function cancel(string $errandId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('errands/'.self::id($errandId).'/cancel', $params, $options);
    }

    /**
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function approveOverspend(string $errandId, array $options = []): KcaborObject
    {
        return $this->post('errands/'.self::id($errandId).'/overspend/approve', [], $options);
    }

    /**
     * @param  array{reason: string}  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function disputeOverspend(string $errandId, array $params, array $options = []): KcaborObject
    {
        return $this->post('errands/'.self::id($errandId).'/overspend/dispute', $params, $options);
    }

    public function events(string $errandId): Collection
    {
        return $this->list('errands/'.self::id($errandId).'/events');
    }

    public function location(string $errandId): KcaborObject
    {
        return $this->get('errands/'.self::id($errandId).'/location');
    }

    public function receipt(string $errandId): KcaborObject
    {
        return $this->get('errands/'.self::id($errandId).'/receipt');
    }
}
