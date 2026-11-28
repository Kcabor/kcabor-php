<?php

declare(strict_types=1);

namespace Kcabor\Tests;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Kcabor\CustomerClient;
use Kcabor\Exception\ApiConnectionException;
use Kcabor\Exception\AuthenticationException;
use Kcabor\Exception\BillingException;
use Kcabor\Exception\IdempotencyException;
use Kcabor\Exception\InvalidRequestException;
use Kcabor\Exception\RateLimitException;
use Kcabor\KcaborClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class ClientTest extends TestCase
{
    /** @var list<array{request: RequestInterface}> */
    private array $history = [];

    /** @var list<float> */
    private array $sleeps = [];

    /**
     * @param  list<Response|\Throwable>  $responses
     */
    private function client(array $responses, string $key = 'kc_test_sk_abc', int $maxRetries = 2): KcaborClient
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new KcaborClient($key, [
            'handler' => $stack,
            'max_retries' => $maxRetries,
            'sleep' => function (float $seconds): void {
                $this->sleeps[] = $seconds;
            },
        ]);
    }

    private static function json(int $status, array $body, array $headers = []): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'] + $headers, json_encode($body));
    }

    public function test_it_detects_the_environment_from_the_key(): void
    {
        $this->assertSame('test', $this->client([])->environment());
        $this->assertSame('live', $this->client([], 'kc_live_sk_abc')->environment());
    }

    public function test_it_rejects_a_value_that_is_not_a_secret_key(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new KcaborClient('sk_something_else');
    }

    public function test_create_quote_sends_auth_json_and_an_idempotency_key(): void
    {
        $client = $this->client([self::json(201, ['data' => ['id' => 'quo_1', 'object' => 'delivery_quote', 'total' => 250000], 'meta' => ['request_id' => 'req_1']])]);

        $quote = $client->deliveryQuotes->create([
            'pickup' => ['address' => '12 Adeola Odeku, Victoria Island, Lagos'],
            'dropoffs' => [['address' => '1 Admiralty Way, Lekki']],
        ]);

        $this->assertSame('quo_1', $quote->id);
        $this->assertSame(250000, $quote['total']);
        $this->assertSame('req_1', $quote->requestId());

        $request = $this->history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://api.kcabor.com/v1/delivery-quotes', (string) $request->getUri());
        $this->assertSame('Bearer kc_test_sk_abc', $request->getHeaderLine('Authorization'));
        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $request->getHeaderLine('Idempotency-Key'));
        $this->assertSame('1 Admiralty Way, Lekki', json_decode((string) $request->getBody(), true)['dropoffs'][0]['address']);
    }

    public function test_a_caller_idempotency_key_wins_and_gets_reused_on_retry(): void
    {
        $client = $this->client([
            self::json(503, ['error' => ['type' => 'api_error', 'code' => 'internal_error', 'message' => 'Down']]),
            self::json(201, ['data' => ['id' => 'del_1', 'status' => 'pending']]),
        ]);

        $delivery = $client->deliveries->create(['quote_id' => 'quo_1', 'reference' => 'ORDER-1'], ['idempotency_key' => 'order-1']);

        $this->assertSame('del_1', $delivery->id);
        $this->assertCount(2, $this->history);
        $this->assertSame('order-1', $this->history[0]['request']->getHeaderLine('Idempotency-Key'));
        $this->assertSame('order-1', $this->history[1]['request']->getHeaderLine('Idempotency-Key'));
    }

    public function test_the_generated_idempotency_key_is_the_same_on_every_retry(): void
    {
        $client = $this->client([
            self::json(500, ['error' => ['type' => 'api_error']]),
            self::json(201, ['data' => ['id' => 'del_1']]),
        ]);

        $client->deliveries->create(['quote_id' => 'quo_1']);

        $this->assertSame(
            $this->history[0]['request']->getHeaderLine('Idempotency-Key'),
            $this->history[1]['request']->getHeaderLine('Idempotency-Key'),
        );
    }

    public function test_get_requests_carry_no_idempotency_key_and_encode_the_query(): void
    {
        $client = $this->client([self::json(200, ['data' => [], 'meta' => ['has_more' => false, 'next_cursor' => null]])]);

        $client->deliveries->all(['limit' => 5, 'status' => 'delivered', 'reference' => null]);

        $request = $this->history[0]['request'];
        $this->assertFalse($request->hasHeader('Idempotency-Key'));
        $this->assertSame('limit=5&status=delivered', $request->getUri()->getQuery());
    }

    public function test_it_honours_retry_after_on_429(): void
    {
        $client = $this->client([
            self::json(429, ['error' => ['type' => 'rate_limit_error', 'code' => 'rate_limited', 'message' => 'Slow down']], ['Retry-After' => '3']),
            self::json(200, ['data' => ['ok' => true]]),
        ]);

        $client->account->ping();

        $this->assertSame([3.0], $this->sleeps);
    }

    public function test_it_gives_up_after_max_retries_with_a_rate_limit_exception(): void
    {
        $limited = fn () => self::json(429, ['error' => ['type' => 'rate_limit_error', 'code' => 'rate_limited', 'message' => 'Slow down', 'request_id' => 'req_9']], ['Retry-After' => '1']);
        $client = $this->client([$limited(), $limited(), $limited()]);

        try {
            $client->account->ping();
            $this->fail('Expected a RateLimitException');
        } catch (RateLimitException $e) {
            $this->assertSame('rate_limited', $e->errorCode);
            $this->assertSame('req_9', $e->requestId);
            $this->assertSame(1, $e->retryAfter());
            $this->assertSame(429, $e->httpStatus);
        }

        $this->assertCount(3, $this->history);
    }

    public function test_it_does_not_retry_4xx_errors(): void
    {
        $client = $this->client([self::json(422, ['error' => ['type' => 'invalid_request_error', 'code' => 'address_out_of_coverage', 'message' => 'Out of coverage', 'param' => 'dropoffs.0.address', 'request_id' => 'req_2']])]);

        try {
            $client->deliveryQuotes->create(['pickup' => ['address' => 'x'], 'dropoffs' => [['address' => 'y']]]);
            $this->fail('Expected an InvalidRequestException');
        } catch (InvalidRequestException $e) {
            $this->assertSame('address_out_of_coverage', $e->errorCode);
            $this->assertSame('dropoffs.0.address', $e->param);
            $this->assertSame('req_2', $e->requestId);
            $this->assertSame('Out of coverage', $e->getMessage());
        }

        $this->assertCount(1, $this->history);
    }

    /**
     * @return array<string, array{0: string, 1: int, 2: class-string}>
     */
    public static function errorTypes(): array
    {
        return [
            'authentication' => ['authentication_error', 401, AuthenticationException::class],
            'billing' => ['billing_error', 402, BillingException::class],
            'idempotency' => ['idempotency_error', 409, IdempotencyException::class],
        ];
    }

    #[DataProvider('errorTypes')]
    public function test_each_error_type_maps_to_its_exception(string $type, int $status, string $class): void
    {
        $client = $this->client([self::json($status, ['error' => ['type' => $type, 'code' => 'x', 'message' => 'm']])]);

        $this->expectException($class);
        $client->account->me();
    }

    public function test_connection_errors_are_retried_then_wrapped(): void
    {
        $request = new Request('GET', 'https://api.kcabor.com/v1/ping');
        $client = $this->client([
            new ConnectException('timeout', $request),
            new ConnectException('timeout', $request),
            new ConnectException('timeout', $request),
        ]);

        $this->expectException(ApiConnectionException::class);
        $client->account->ping();
    }

    public function test_auto_paging_follows_next_cursor(): void
    {
        $client = $this->client([
            self::json(200, ['data' => [['id' => 'del_3'], ['id' => 'del_2']], 'meta' => ['has_more' => true, 'next_cursor' => 'del_2']]),
            self::json(200, ['data' => [['id' => 'del_1']], 'meta' => ['has_more' => false, 'next_cursor' => null]]),
        ]);

        $ids = [];
        foreach ($client->deliveries->all(['limit' => 2])->autoPagingIterator() as $delivery) {
            $ids[] = $delivery->id;
        }

        $this->assertSame(['del_3', 'del_2', 'del_1'], $ids);
        parse_str($this->history[1]['request']->getUri()->getQuery(), $query);
        $this->assertSame(['starting_after' => 'del_2', 'limit' => '2'], $query);
    }

    public function test_path_ids_are_url_encoded(): void
    {
        $client = $this->client([self::json(200, ['data' => ['id' => 'del_1']])]);

        $client->deliveries->cancel('del_1/../x', ['reason' => 'Changed mind']);

        $this->assertSame('/v1/deliveries/del_1%2F..%2Fx/cancel', $this->history[0]['request']->getUri()->getPath());
    }

    public function test_store_and_sandbox_paths(): void
    {
        $client = $this->client([
            self::json(200, ['data' => ['id' => 'ord_1', 'status' => 'accepted']]),
            self::json(200, ['data' => ['id' => 'del_1', 'status' => 'picked_up']]),
        ]);

        $client->storeOrders->accept('42', 'ord_1', ['prep_minutes' => 15]);
        $client->sandbox->advanceDelivery('del_1', ['status' => 'picked_up']);

        $this->assertSame('/v1/stores/42/orders/ord_1/accept', $this->history[0]['request']->getUri()->getPath());
        $this->assertSame('/v1/sandbox/deliveries/del_1/advance', $this->history[1]['request']->getUri()->getPath());
    }

    public function test_customer_client_uses_the_access_token(): void
    {
        $stack = HandlerStack::create(new MockHandler([self::json(200, ['data' => ['id' => 'cus_1']])]));
        $stack->push(Middleware::history($this->history));
        $client = new CustomerClient('kc_live_oat_xyz', ['handler' => $stack]);

        $client->customer->profile();

        $this->assertSame('live', $client->environment());
        $this->assertSame('Bearer kc_live_oat_xyz', $this->history[0]['request']->getHeaderLine('Authorization'));
        $this->assertSame('/v1/customer/profile', $this->history[0]['request']->getUri()->getPath());
    }
}
