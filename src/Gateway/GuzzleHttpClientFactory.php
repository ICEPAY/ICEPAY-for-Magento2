<?php

declare(strict_types=1);

namespace Icepay\Payment\Gateway;

use GuzzleHttp\Client;
use Psr\Http\Client\ClientInterface;

final class GuzzleHttpClientFactory implements HttpClientFactoryInterface
{
    public function create(array $config): ClientInterface
    {
        return new Client($config);
    }
}
