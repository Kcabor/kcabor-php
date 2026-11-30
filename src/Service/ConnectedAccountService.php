<?php

declare(strict_types=1);

namespace Kcabor\Service;

use Kcabor\Collection;
use Kcabor\KcaborObject;

/**
 * Kcabor Connect (platforms): the merchants you onboard and run. Needs a platform key with connect:read or
 * connect:write. These calls never carry the Kcabor-Account header, even on a client made with forAccount().
 */
final class ConnectedAccountService extends AbstractService
{
    /**
     * @param  array{status?: string, platform_reference?: string, limit?: int, starting_after?: string}  $params
     */
    public function all(array $params = []): Collection
    {
        return $this->list('connected-accounts', $params, ['kcabor_account' => null]);
    }

    /**
     * @param  array{requested_scopes: list<string>, platform_reference?: string, business_type?: string, email?: string, phone?: string, business?: array<string, mixed>, store?: array<string, mixed>, fee_payer?: string, application_fee?: array{percent_bps?: int, flat_kobo?: int}, metadata?: array<string, string>}  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function create(array $params, array $options = []): KcaborObject
    {
        return $this->post('connected-accounts', $params, ['kcabor_account' => null] + $options);
    }

    public function retrieve(string $accountId): KcaborObject
    {
        return $this->get('connected-accounts/'.self::id($accountId), [], ['kcabor_account' => null]);
    }

    /**
     * @param  array<string, mixed>  $params  platform_reference, business_type, prefill, requested_scopes, fee_payer, application_fee, metadata
     */
    public function update(string $accountId, array $params): KcaborObject
    {
        return $this->patch('connected-accounts/'.self::id($accountId), $params, ['kcabor_account' => null]);
    }

    /**
     * Disconnect the account. Takes effect at once.
     *
     * @param  array{reason?: string}  $params
     * @param  array{idempotency_key?: string|null}  $options
     */
    public function deauthorize(string $accountId, array $params = [], array $options = []): KcaborObject
    {
        return $this->post('connected-accounts/'.self::id($accountId).'/deauthorize', $params, ['kcabor_account' => null] + $options);
    }

    /**
     * Mint a one-time hosted onboarding link. The url is shown once: send the merchant there straight away.
     * No Idempotency-Key is sent: this response is never replayed.
     *
     * @param  array{return_url: string, refresh_url: string, type?: string}  $params  type: account_onboarding (default) or account_update
     */
    public function createOnboardingLink(string $accountId, array $params): KcaborObject
    {
        return $this->post('connected-accounts/'.self::id($accountId).'/onboarding-links', $params, ['kcabor_account' => null, 'idempotency_key' => null]);
    }
}
