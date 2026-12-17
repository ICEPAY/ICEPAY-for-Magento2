<?php

declare(strict_types=1);

namespace Icepay\Payment\Gateway;

use Psr\Http\Client\ClientInterface;

interface HttpClientFactoryInterface
{
    public function create(array $config): ClientInterface;
}
