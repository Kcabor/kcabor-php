<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Webhook endpoints. The signing secret (whsec_...) comes back only from create() and rollSecret().
 * Scope webhooks:manage.
 */
final class WebhookEndpointService extends AbstractService
{
    public function all(): Collection
    {
        return $this->list('webhook-endpoints');
    }

    /**
     * @param  array{url: string, events?: list<string>|null, description?: string}  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function create(array $params, array $options = []): KcaborObject
    {
        return $this->post('webhook-endpoints', $params, $options);
    }

    public function retrieve(string $endpointId): KcaborObject
    {
        return $this->get('webhook-endpoints/'.self::id($endpointId));
    }

    /**
     * @param  array<string, mixed>  $params  url, events, description, enabled...
     */
    public function update(string $endpointId, array $params): KcaborObject
    {
        return $this->patch('webhook-endpoints/'.self::id($endpointId), $params);
    }

    public function remove(string $endpointId): KcaborObject
    {
        return $this->delete('webhook-endpoints/'.self::id($endpointId));
    }

    /** Send a test event to the endpoint. */
    public function test(string $endpointId): KcaborObject
    {
        return $this->post('webhook-endpoints/'.self::id($endpointId).'/test');
    }

    public function rollSecret(string $endpointId): KcaborObject
    {
        return $this->post('webhook-endpoints/'.self::id($endpointId).'/roll-secret');
    }
}
