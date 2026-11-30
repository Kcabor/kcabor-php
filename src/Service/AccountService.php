<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\KcaborObject;

/**
 * GET /ping and GET /me.
 */
final class AccountService extends AbstractService
{
    /** Check the key works. */
    public function ping(array $options = []): KcaborObject
    {
        return $this->get('ping', [], $options);
    }

    /** The business, key, environment and scopes behind this key. */
    public function me(array $options = []): KcaborObject
    {
        return $this->get('me', [], $options);
    }
}
