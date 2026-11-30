<?php

declare(strict_types=1);

namespace Kcabor;

use InvalidArgumentException;
use Kcabor\Service\AccountService;
use Kcabor\Service\BillingService;
use Kcabor\Service\BillService;
use Kcabor\Service\CatalogueService;
use Kcabor\Service\ConnectedAccountService;
use Kcabor\Service\ConnectService;
use Kcabor\Service\DeliveryQuoteService;
use Kcabor\Service\DeliveryService;
use Kcabor\Service\ErrandService;
use Kcabor\Service\EventService;
use Kcabor\Service\RideService;
use Kcabor\Service\SandboxService;
use Kcabor\Service\StoreOrderService;
use Kcabor\Service\StoreService;
use Kcabor\Service\WebhookEndpointService;

/**
 * Kcabor Developer API client for a business secret key.
 *
 *   $kcabor = new Kcabor\KcaborClient('kc_test_sk_...');
 *   $quote = $kcabor->deliveryQuotes->create([...]);
 *
 * Test or live is decided by the key: kc_test_sk_... is the sandbox, kc_live_sk_... is live. Same host.
 *
 * Options: base_url, timeout (30 s), connect_timeout (10 s), max_retries (2), max_retry_delay (30 s),
 * http_client (a Guzzle ClientInterface), handler (a Guzzle handler, for tests), user_agent, headers.
 * Platforms (Kcabor Connect): kcabor_account (acct_...) acts for one connected account on every request; see forAccount().
 */
final class KcaborClient
{
    public readonly AccountService $account;

    public readonly DeliveryQuoteService $deliveryQuotes;

    public readonly DeliveryService $deliveries;

    public readonly ErrandService $errands;

    public readonly RideService $rides;

    public readonly BillService $bills;

    public readonly BillingService $billing;

    public readonly StoreService $stores;

    public readonly CatalogueService $catalogue;

    public readonly StoreOrderService $storeOrders;

    public readonly WebhookEndpointService $webhookEndpoints;

    public readonly EventService $events;

    public readonly SandboxService $sandbox;

    /** Platforms: create, read, update and disconnect the merchants you onboard. */
    public readonly ConnectedAccountService $connectedAccounts;

    /** Platforms: "Connect with Kcabor" (OAuth) helpers. */
    public readonly ConnectService $connect;

    private readonly HttpTransport $transport;

    /**
     * @param  array<string, mixed>  $options
     */
    public function __construct(private readonly string $apiKey, private readonly array $options = [])
    {
        if (! preg_match('/^kc_(test|live)_sk_/', $apiKey)) {
            throw new InvalidArgumentException('A Kcabor secret key starts with kc_test_sk_ or kc_live_sk_. Customer access tokens go to CustomerClient.');
        }

        $this->transport = new HttpTransport($apiKey, $options);
        $this->account = new AccountService($this->transport);
        $this->deliveryQuotes = new DeliveryQuoteService($this->transport);
        $this->deliveries = new DeliveryService($this->transport);
        $this->errands = new ErrandService($this->transport);
        $this->rides = new RideService($this->transport);
        $this->bills = new BillService($this->transport);
        $this->billing = new BillingService($this->transport);
        $this->stores = new StoreService($this->transport);
        $this->catalogue = new CatalogueService($this->transport);
        $this->storeOrders = new StoreOrderService($this->transport);
        $this->webhookEndpoints = new WebhookEndpointService($this->transport);
        $this->events = new EventService($this->transport);
        $this->sandbox = new SandboxService($this->transport);
        $this->connectedAccounts = new ConnectedAccountService($this->transport);
        $this->connect = new ConnectService($this->transport);
    }

    /**
     * A client that acts for one connected account: every request carries Kcabor-Account: acct_...
     * Same key, same options; this client is not changed. Pass null to act for the platform itself.
     *
     *   $kcabor->forAccount('acct_01jf...')->stores->all();
     */
    public function forAccount(?string $account): self
    {
        return new self($this->apiKey, ['kcabor_account' => $account] + $this->options);
    }

    /** "test" or "live", from the key prefix. */
    public function environment(): string
    {
        return Environment::fromKey($this->apiKey);
    }

    public function isTest(): bool
    {
        return $this->environment() === Environment::TEST;
    }

    /**
     * Call any endpoint the SDK has no method for yet.
     *
     * @param  array<string, mixed>|null  $query
     * @param  array<string, mixed>|null  $body
     * @param  array{idempotency_key?: string|null, headers?: array<string, string>, kcabor_account?: string|null}  $options
     * @return array{status: int, body: array<string, mixed>, headers: array<string, list<string>>}
     */
    public function request(string $method, string $path, ?array $query = null, ?array $body = null, array $options = []): array
    {
        return $this->transport->request($method, $path, $query, $body, $options);
    }
}
