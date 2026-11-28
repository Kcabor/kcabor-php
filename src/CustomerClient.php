<?php

declare(strict_types=1);

namespace Kcabor;

use InvalidArgumentException;
use Kcabor\Service\CustomerService;

/**
 * Customer Ordering API client for an OAuth access token (kc_test_oat_... / kc_live_oat_...).
 * Get the token with Kcabor\OAuth\OAuthClient (authorization code + PKCE).
 *
 *   $customer = new Kcabor\CustomerClient($accessToken);
 *   $stores = $customer->customer->stores(['address_id' => 12]);
 */
final class CustomerClient
{
    public readonly CustomerService $customer;

    private readonly HttpTransport $transport;

    /**
     * @param  array<string, mixed>  $options  Same options as KcaborClient.
     */
    public function __construct(private readonly string $accessToken, array $options = [])
    {
        if (! preg_match('/^kc_(test|live)_oat_/', $accessToken)) {
            throw new InvalidArgumentException('A customer access token starts with kc_test_oat_ or kc_live_oat_.');
        }

        $this->transport = new HttpTransport($accessToken, $options);
        $this->customer = new CustomerService($this->transport);
    }

    public function environment(): string
    {
        return Environment::fromKey($this->accessToken);
    }
}
