<?php

declare(strict_types=1);

namespace Kcabor\OAuth;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Kcabor\Exception\ApiConnectionException;
use Kcabor\Exception\AuthenticationException;

/**
 * OAuth 2.0 authorization code + PKCE for the Customer Ordering API.
 *
 *   $oauth = new OAuthClient('kc_test_cli_...', 'https://app.example.com/callback');
 *   $pkce = Pkce::generate(); $state = Pkce::state();          // keep both in the session
 *   header('Location: '.$oauth->authorizationUrl(['orders:read', 'orders:write'], $state, $pkce));
 *   // on the callback, after checking state:
 *   $tokens = $oauth->exchangeCode($_GET['code'], $pkce->verifier);  // access_token, refresh_token, expires_in, scope
 *
 * Refresh tokens rotate: always store the new one. Replaying a used refresh token revokes the whole grant.
 */
final class OAuthClient
{
    public const AUTHORIZE_URL = 'https://partners.kcabor.com/oauth/authorize';

    public const TOKEN_BASE_URL = 'https://api.kcabor.com';

    private ClientInterface $http;

    /**
     * @param  array{authorize_url?: string, token_base_url?: string, client_secret?: string, http_client?: ClientInterface, handler?: callable, timeout?: float}  $options
     */
    public function __construct(
        private readonly string $clientId,
        private readonly string $redirectUri,
        private readonly array $options = [],
    ) {
        $this->http = $options['http_client'] ?? new GuzzleClient(array_filter([
            'timeout' => (float) ($options['timeout'] ?? 30.0),
            'http_errors' => false,
            'handler' => $options['handler'] ?? null,
        ], static fn ($value) => $value !== null));
    }

    /**
     * @param  list<string>  $scopes  profile:read, addresses:read, catalogue:read, orders:read, orders:write, wallet:pay
     */
    public function authorizationUrl(array $scopes, string $state, Pkce $pkce): string
    {
        return ($this->options['authorize_url'] ?? self::AUTHORIZE_URL).'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'scope' => implode(' ', $scopes),
            'state' => $state,
            'code_challenge' => $pkce->challenge,
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return array{access_token: string, token_type: string, expires_in: int, refresh_token?: string, scope?: string}
     */
    public function exchangeCode(string $code, string $codeVerifier): array
    {
        return $this->token([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri,
            'code_verifier' => $codeVerifier,
        ]);
    }

    /**
     * @param  list<string>|null  $scopes  Narrow the scopes (never widen).
     * @return array{access_token: string, token_type: string, expires_in: int, refresh_token?: string, scope?: string}
     */
    public function refresh(string $refreshToken, ?array $scopes = null): array
    {
        return $this->token(array_filter([
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'scope' => $scopes !== null ? implode(' ', $scopes) : null,
        ], static fn ($value) => $value !== null));
    }

    /** RFC 7009: always succeeds for a token of this client. */
    public function revoke(string $token): void
    {
        $this->post('/oauth/revoke', ['token' => $token]);
    }

    /**
     * @param  array<string, string>  $params
     * @return array<string, mixed>
     */
    private function token(array $params): array
    {
        [$status, $body] = $this->post('/oauth/token', $params);

        if ($status >= 400 || ! isset($body['access_token'])) {
            $error = is_array($body['error'] ?? null) ? $body['error'] : [];
            $code = is_string($body['error'] ?? null) ? $body['error'] : ($error['code'] ?? 'invalid_grant');
            $message = $body['error_description'] ?? $error['message'] ?? 'The token request was refused.';

            throw new AuthenticationException((string) $message, 'authentication_error', (string) $code, null, $error['request_id'] ?? null, $status, $body);
        }

        return $body;
    }

    /**
     * @param  array<string, string>  $params
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function post(string $path, array $params): array
    {
        $params['client_id'] = $this->clientId;
        if (isset($this->options['client_secret'])) {
            $params['client_secret'] = $this->options['client_secret'];
        }

        try {
            $response = $this->http->request('POST', rtrim($this->options['token_base_url'] ?? self::TOKEN_BASE_URL, '/').$path, [
                'form_params' => $params,
                'headers' => ['Accept' => 'application/json'],
                'http_errors' => false,
            ]);
        } catch (GuzzleException $e) {
            throw new ApiConnectionException('Could not reach the Kcabor OAuth server: '.$e->getMessage(), previous: $e);
        }

        $body = json_decode((string) $response->getBody(), true);

        return [$response->getStatusCode(), is_array($body) ? $body : []];
    }
}
