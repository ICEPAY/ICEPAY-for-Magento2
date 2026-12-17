<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Unit\Gateway;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\RequestOptions;
use Icepay\Payment\Gateway\IcepayClient;
use Icepay\Payment\Test\Fakes\FakeConfig;
use Icepay\Payment\Test\Fakes\FakeHttpClientFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class IcepayClientTest extends TestCase
{
    private const METHODS_RESPONSE = '[{"id":"ideal","logo":"","description":"iDEAL | Wero"}]';

    #[Test]
    public function itAuthenticatesWithTheConfiguredMerchantCredentials(): void
    {
        $transport = FakeHttpClientFactory::returning(self::METHODS_RESPONSE);

        $this->client($transport)->create()->getPaymentMethods();

        $this->assertSame(
            'Basic ' . base64_encode('34914:secret'),
            $transport->lastRequest()->getHeaderLine('Authorization')
        );
    }

    #[Test]
    public function itAuthenticatesWithTheGivenCredentialsInsteadOfTheConfiguredOnes(): void
    {
        $transport = FakeHttpClientFactory::returning(self::METHODS_RESPONSE);

        $this->client($transport)->createWithCredentials('12345', 'other-secret')->getPaymentMethods();

        $this->assertSame(
            'Basic ' . base64_encode('12345:other-secret'),
            $transport->lastRequest()->getHeaderLine('Authorization')
        );
    }

    #[Test]
    public function itAppliesTheGivenTimeoutsToTheRequest(): void
    {
        $transport = FakeHttpClientFactory::returning(self::METHODS_RESPONSE);

        $this->client($transport)->createWithTimeouts(3, 7)->getPaymentMethods();

        $this->assertSame(3, $transport->lastRequestOptions()[RequestOptions::CONNECT_TIMEOUT]);
        $this->assertSame(7, $transport->lastRequestOptions()[RequestOptions::TIMEOUT]);
    }

    private function client(FakeHttpClientFactory $transport): IcepayClient
    {
        return new IcepayClient($transport, new HttpFactory(), FakeConfig::withCredentials());
    }
}
