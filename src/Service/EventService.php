<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Events (the same objects sent to webhooks), kept for replay and reconciliation. Scope events:read.
 */
final class EventService extends AbstractService
{
    /**
     * @param  array{limit?: int, starting_after?: string, type?: string}  $params
     */
    public function all(array $params = []): Collection
    {
        return $this->list('events', $params);
    }

    public function retrieve(string $eventId): KcaborObject
    {
        return $this->get('events/'.self::id($eventId));
    }
}
