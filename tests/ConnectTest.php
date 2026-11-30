<?php

declare(strict_types=1);

namespace Kcabor\Tests;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Kcabor\Exception\ConnectAccountException;
use Kcabor\Exception\InvalidRequestException;
use Kcabor\Exception\PermissionException;
use Kcabor\KcaborClient;
use Kcabor\Service\ConnectService;
use PHPUnit\Framework\TestCase;

final class ConnectTest extends TestCase
{
    /** @var list<array{request: \Psr\Http\Message\RequestInterface}> */
    private array $history = [];

    /**
     * @param  list<Response>  $responses
     */
    private function client(array $responses, array $options = []): KcaborClient
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new KcaborClient('kc_test_sk_abc', ['handler' => $stack, 'max_retries' => 0] + $options);
    }

    private static function json(int $status, array $body): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body));
    }

    private function last(): \Psr\Http\Message\RequestInterface
    {
        return end($this->history)['request'];
    }

    public function test_for_account_sends_the_header_and_leaves_the_original_client_alone(): void
    {
        $client = $this->client([self::json(200, ['data' => []]), self::json(200, ['data' => []])]);
        $scoped = $client->forAccount('acct_01jf8x');

        $scoped->stores->all();
        $this->assertSame('acct_01jf8x', $this->last()->getHeaderLine('Kcabor-Account'));
        $this->assertSame('/v1/stores', $this->last()->getUri()->getPath());

        $client->stores->all();
        $this->assertFalse($this->last()->hasHeader('Kcabor-Account'));
    }

    public function test_the_client_option_and_a_per_request_option_both_work(): void
    {
        $client = $this->client([self::json(200, ['data' => ['id' => 's1']]), self::json(200, ['data' => ['id' => 's1']]), self::json(200, ['data' => ['id' => 's1']])], ['kcabor_account' => 'acct_one']);

        $client->stores->retrieve('s1');
        $this->assertSame('acct_one', $this->last()->getHeaderLine('Kcabor-Account'));

        $client->stores->retrieve('s1', ['kcabor_account' => 'acct_two']);
        $this->assertSame('acct_two', $this->last()->getHeaderLine('Kcabor-Account'));

        $client->stores->retrieve('s1', ['kcabor_account' => null]);
        $this->assertFalse($this->last()->hasHeader('Kcabor-Account'));
    }

    public function test_per_request_option_works_on_writes_and_pages_keep_the_account(): void
    {
        $client = $this->client([
            self::json(200, ['data' => [['id' => 'o1']], 'meta' => ['has_more' => true, 'next_cursor' => 'o1']]),
            self::json(200, ['data' => [['id' => 'o2']], 'meta' => ['has_more' => false]]),
            self::json(200, ['data' => ['id' => 'o1']]),
        ]);

        $page = $client->storeOrders->all('s1', [], ['kcabor_account' => 'acct_one']);
        $page->nextPage();
        $this->assertSame('acct_one', $this->last()->getHeaderLine('Kcabor-Account'));
        $this->assertStringContainsString('starting_after=o1', $this->last()->getUri()->getQuery());

        $client->storeOrders->accept('s1', 'o1', [], ['kcabor_account' => 'acct_one']);
        $this->assertSame('acct_one', $this->last()->getHeaderLine('Kcabor-Account'));
        $this->assertSame('POST', $this->last()->getMethod());
    }

    public function test_it_refuses_a_value_that_is_not_an_account_id(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->client([])->forAccount('biz_123');
    }

    public function test_connected_accounts_create_never_sends_the_header_and_sends_an_idempotency_key(): void
    {
        $client = $this->client([self::json(201, ['data' => ['id' => 'acct_1', 'object' => 'connected_account', 'status' => 'pending', 'requirements' => ['currently_due' => ['kyc.identity']]], 'meta' => ['request_id' => 'req_1']])])->forAccount('acct_other');

        $account = $client->connectedAccounts->create(['requested_scopes' => ['stores:read', 'orders:read'], 'platform_reference' => 'shop-1']);

        $request = $this->last();
        $this->assertSame('/v1/connected-accounts', $request->getUri()->getPath());
        $this->assertFalse($request->hasHeader('Kcabor-Account'));
        $this->assertNotSame('', $request->getHeaderLine('Idempotency-Key'));
        $this->assertSame(['requested_scopes' => ['stores:read', 'orders:read'], 'platform_reference' => 'shop-1'], json_decode((string) $request->getBody(), true));
        $this->assertSame('acct_1', $account->id);
        $this->assertSame('pending', $account->status);
        $this->assertSame(['kyc.identity'], $account->requirements['currently_due']);
    }

    public function test_connected_account_retrieve_all_update_and_deauthorize_routes(): void
    {
        $client = $this->client([
            self::json(200, ['data' => ['id' => 'acct_1']]),
            self::json(200, ['data' => [['id' => 'acct_1']], 'meta' => ['has_more' => false]]),
            self::json(200, ['data' => ['id' => 'acct_1']]),
            self::json(200, ['data' => ['id' => 'acct_1', 'status' => 'deauthorized']]),
        ]);

        $client->connectedAccounts->retrieve('acct_1');
        $this->assertSame('GET /v1/connected-accounts/acct_1', $this->last()->getMethod().' '.$this->last()->getUri()->getPath());

        $client->connectedAccounts->all(['status' => 'active', 'limit' => 5]);
        $this->assertSame('status=active&limit=5', $this->last()->getUri()->getQuery());

        $client->connectedAccounts->update('acct_1', ['metadata' => ['plan' => 'pro']]);
        $this->assertSame('PATCH', $this->last()->getMethod());

        $result = $client->connectedAccounts->deauthorize('acct_1', ['reason' => 'Closed shop']);
        $this->assertSame('/v1/connected-accounts/acct_1/deauthorize', $this->last()->getUri()->getPath());
        $this->assertSame('deauthorized', $result->status);
    }

    public function test_onboarding_links_send_no_idempotency_key(): void
    {
        $client = $this->client([self::json(201, ['data' => ['object' => 'onboarding_link', 'url' => 'https://partners.kcabor.com/connect/onboarding/abc']])]);

        $link = $client->connectedAccounts->createOnboardingLink('acct_1', ['return_url' => 'https://app.example.com/done', 'refresh_url' => 'https://app.example.com/again']);

        $this->assertSame('/v1/connected-accounts/acct_1/onboarding-links', $this->last()->getUri()->getPath());
        $this->assertFalse($this->last()->hasHeader('Idempotency-Key'));
        $this->assertStringContainsString('/connect/onboarding/', $link->url);
    }

    public function test_exchange_code_posts_the_pkce_verifier(): void
    {
        $client = $this->client([self::json(200, ['data' => ['id' => 'acct_9', 'object' => 'connected_account']])]);

        $account = $client->connect->exchangeCode(['code' => 'c', 'code_verifier' => 'v', 'redirect_uri' => 'https://app.example.com/cb']);

        $this->assertSame('/v1/connect/oauth/token', $this->last()->getUri()->getPath());
        $this->assertSame('acct_9', $account->id);
    }

    public function test_authorize_url_carries_the_documented_parameters(): void
    {
        $pkce = ConnectService::pkce();
        $url = ConnectService::authorizeUrl([
            'platform' => 'biz_abc1234567', 'redirect_uri' => 'https://app.example.com/cb', 'scope' => ['stores:read', 'orders:read'],
            'state' => 'xyz', 'code_challenge' => $pkce->challenge, 'environment' => 'test',
        ]);

        $parts = parse_url($url);
        parse_str($parts['query'], $query);
        $this->assertSame('/connect/authorize', $parts['path']);
        $this->assertSame('stores:read orders:read', $query['scope']);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame('test', $query['environment']);
        $this->assertSame('xyz', $query['state']);
        $this->assertSame(43, strlen($query['code_challenge']));
    }

    public function test_sandbox_connected_account_helpers(): void
    {
        $client = $this->client([self::json(200, ['data' => ['id' => 'acct_1']]), self::json(200, ['data' => []]), self::json(200, ['data' => []]), self::json(200, ['data' => []])]);

        $client->sandbox->advanceConnectedAccount('acct_1', ['to' => 'restricted', 'requirement' => 'kyc.identity']);
        $this->assertSame('/v1/sandbox/connected-accounts/acct_1/advance', $this->last()->getUri()->getPath());
        $this->assertSame(['to' => 'restricted', 'requirement' => 'kyc.identity'], json_decode((string) $this->last()->getBody(), true));

        $client->sandbox->deauthorizeConnectedAccountAsMerchant('acct_1');
        $this->assertSame('/v1/sandbox/connected-accounts/acct_1/deauthorize-as-merchant', $this->last()->getUri()->getPath());

        $client->sandbox->approveConnectedAccountStore('acct_1', '12');
        $this->assertSame('/v1/sandbox/connected-accounts/acct_1/stores/12/approve', $this->last()->getUri()->getPath());

        $client->sandbox->suspendConnectedAccountStore('acct_1', '12');
        $this->assertSame('/v1/sandbox/connected-accounts/acct_1/stores/12/suspend', $this->last()->getUri()->getPath());
    }

    public function test_new_fields_are_readable(): void
    {
        $client = $this->client([self::json(200, ['data' => ['id' => 'del_1', 'account' => 'acct_1', 'paid_by' => 'platform', 'application_fee' => ['amount' => 5000, 'status' => 'pending']]])]);

        $delivery = $client->forAccount('acct_1')->deliveries->retrieve('del_1');

        $this->assertSame('acct_1', $delivery->account);
        $this->assertSame('platform', $delivery->paid_by);
        $this->assertSame(5000, $delivery->application_fee['amount']);
    }

    public function test_connect_errors_map_to_exceptions(): void
    {
        $error = fn (string $type, string $code, int $status) => self::json($status, ['error' => ['type' => $type, 'code' => $code, 'message' => 'm', 'request_id' => 'req_1']]);
        $client = $this->client([
            $error('permission_error', 'account_not_active', 403),
            $error('permission_error', 'scope_not_granted', 403),
            $error('invalid_request_error', 'account_not_found', 404),
            $error('invalid_request_error', 'account_header_not_allowed', 400),
            $error('permission_error', 'delivery_managed_by_platform', 403),
        ])->forAccount('acct_1');

        foreach (['account_not_active', 'scope_not_granted'] as $code) {
            try {
                $client->stores->all();
                $this->fail('Expected '.$code);
            } catch (ConnectAccountException $e) {
                $this->assertInstanceOf(PermissionException::class, $e);
                $this->assertSame($code, $e->errorCode);
            }
        }

        foreach (['account_not_found', 'account_header_not_allowed'] as $code) {
            try {
                $client->stores->all();
                $this->fail('Expected '.$code);
            } catch (InvalidRequestException $e) {
                $this->assertSame($code, $e->errorCode);
            }
        }

        try {
            $client->deliveries->tip('del_1', ['amount' => 100]);
            $this->fail('Expected delivery_managed_by_platform');
        } catch (PermissionException $e) {
            $this->assertNotInstanceOf(ConnectAccountException::class, $e);
            $this->assertSame('delivery_managed_by_platform', $e->errorCode);
        }
    }
}
