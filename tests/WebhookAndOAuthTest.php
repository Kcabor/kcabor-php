<?php

declare(strict_types=1);

namespace Kcabor\Tests;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Kcabor\Exception\AuthenticationException;
use Kcabor\Exception\SignatureVerificationException;
use Kcabor\OAuth\OAuthClient;
use Kcabor\OAuth\Pkce;
use Kcabor\Webhook;
use PHPUnit\Framework\TestCase;

final class WebhookAndOAuthTest extends TestCase
{
    private const SECRET = 'whsec_test_secret';

    private const BODY = '{"id":"evt_1","object":"event","type":"delivery.delivered","data":{"object":{"id":"del_1","status":"delivered"}}}';

    public function test_a_valid_signature_constructs_the_event(): void
    {
        $now = 1764581400;
        $header = 't='.$now.',v1='.hash_hmac('sha256', $now.'.'.self::BODY, self::SECRET);

        $event = Webhook::constructEvent(self::BODY, $header, self::SECRET, now: $now + 10);

        $this->assertSame('delivery.delivered', $event->type);
        $this->assertSame('del_1', $event->data['object']['id']);
    }

    public function test_any_matching_v1_is_accepted_during_a_secret_roll(): void
    {
        $now = 1764581400;
        $header = 't='.$now.',v1='.str_repeat('0', 64).',v1='.Webhook::sign(self::BODY, self::SECRET, $now);

        $this->assertTrue(Webhook::isValid(self::BODY, $header, self::SECRET, now: $now));
    }

    public function test_a_tampered_body_fails(): void
    {
        $now = 1764581400;
        $header = Webhook::header(self::BODY, self::SECRET, $now);

        $this->expectException(SignatureVerificationException::class);
        Webhook::verifySignature(str_replace('delivered', 'cancelled', self::BODY), $header, self::SECRET, now: $now);
    }

    public function test_an_old_timestamp_fails(): void
    {
        $now = 1764581400;
        $header = Webhook::header(self::BODY, self::SECRET, $now - 301);

        $this->assertFalse(Webhook::isValid(self::BODY, $header, self::SECRET, now: $now));
        $this->assertTrue(Webhook::isValid(self::BODY, $header, self::SECRET, tolerance: 0, now: $now));
    }

    public function test_a_malformed_header_or_wrong_secret_fails(): void
    {
        $now = 1764581400;
        $this->assertFalse(Webhook::isValid(self::BODY, 'garbage', self::SECRET, now: $now));
        $this->assertFalse(Webhook::isValid(self::BODY, Webhook::header(self::BODY, 'whsec_other', $now), self::SECRET, now: $now));
    }

    public function test_pkce_challenge_is_s256_of_the_verifier(): void
    {
        // RFC 7636 appendix B test vector.
        $this->assertSame('E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM', Pkce::challenge('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk'));

        $pkce = Pkce::generate();
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43,128}$/', $pkce->verifier);
        $this->assertSame(Pkce::challenge($pkce->verifier), $pkce->challenge);
    }

    public function test_authorization_url_and_code_exchange(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([
            new Response(200, [], json_encode(['access_token' => 'kc_test_oat_1', 'refresh_token' => 'kc_test_ort_1', 'token_type' => 'Bearer', 'expires_in' => 3600])),
            new Response(400, [], json_encode(['error' => 'invalid_grant', 'error_description' => 'The code was already used.'])),
        ]));
        $stack->push(Middleware::history($history));
        $oauth = new OAuthClient('kc_test_cli_1', 'https://app.example.com/callback', ['handler' => $stack]);

        $pkce = Pkce::generate();
        $url = $oauth->authorizationUrl(['orders:read', 'orders:write'], 'state123', $pkce);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertStringStartsWith('https://partners.kcabor.com/oauth/authorize?', $url);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame($pkce->challenge, $query['code_challenge']);
        $this->assertSame('orders:read orders:write', $query['scope']);

        $tokens = $oauth->exchangeCode('kc_oac_1', $pkce->verifier);
        $this->assertSame('kc_test_oat_1', $tokens['access_token']);
        $this->assertSame('https://api.kcabor.com/oauth/token', (string) $history[0]['request']->getUri());
        parse_str((string) $history[0]['request']->getBody(), $form);
        $this->assertSame(['grant_type' => 'authorization_code', 'code' => 'kc_oac_1', 'redirect_uri' => 'https://app.example.com/callback', 'code_verifier' => $pkce->verifier, 'client_id' => 'kc_test_cli_1'], $form);

        try {
            $oauth->exchangeCode('kc_oac_1', $pkce->verifier);
            $this->fail('Expected an AuthenticationException');
        } catch (AuthenticationException $e) {
            $this->assertSame('invalid_grant', $e->errorCode);
        }
    }
}
