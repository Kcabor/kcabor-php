<?php

declare(strict_types=1);

namespace Kcabor\Service;

use InvalidArgumentException;
use Kcabor\KcaborObject;
use Kcabor\OAuth\Pkce;

/**
 * "Connect with Kcabor" (OAuth with PKCE S256) for platforms. Send the merchant to authorizeUrl(), check the
 * returned state, then exchangeCode() with your own secret key. No token is issued: act for the returned
 * account with the Kcabor-Account header (KcaborClient::forAccount()).
 */
final class ConnectService extends AbstractService
{
    public const DEFAULT_AUTHORIZE_BASE = 'https://partners.kcabor.com';

    /**
     * The consent page URL. Keep the Pkce verifier and the state in the merchant's session.
     *
     * @param  array{platform: string, redirect_uri: string, scope: string|list<string>, state: string, code_challenge: string, environment?: string, base_url?: string}  $params  platform is your biz_... id
     */
    public static function authorizeUrl(array $params): string
    {
        foreach (['platform', 'redirect_uri', 'scope', 'state', 'code_challenge'] as $required) {
            if (empty($params[$required])) {
                throw new InvalidArgumentException('authorizeUrl() needs '.$required.'.');
            }
        }

        $query = [
            'platform' => $params['platform'],
            'redirect_uri' => $params['redirect_uri'],
            'response_type' => 'code',
            'scope' => is_array($params['scope']) ? implode(' ', $params['scope']) : $params['scope'],
            'state' => $params['state'],
            'code_challenge' => $params['code_challenge'],
            'code_challenge_method' => 'S256',
        ];

        if (($params['environment'] ?? 'live') === 'test') {
            $query['environment'] = 'test';
        }

        return rtrim($params['base_url'] ?? self::DEFAULT_AUTHORIZE_BASE, '/').'/connect/authorize?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /** A fresh PKCE verifier and S256 challenge. */
    public static function pkce(): Pkce
    {
        return Pkce::generate();
    }

    /**
     * Redeem the single-use code (valid 5 minutes). The response is the connected account.
     *
     * @param  array{code: string, code_verifier: string, redirect_uri: string}  $params
     */
    public function exchangeCode(array $params): KcaborObject
    {
        return $this->post('connect/oauth/token', $params, ['kcabor_account' => null, 'idempotency_key' => null]);
    }
}
