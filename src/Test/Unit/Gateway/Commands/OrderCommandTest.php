<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Unit\Gateway\Commands;

use GuzzleHttp\Psr7\HttpFactory;
use Icepay\Payment\Gateway\Commands\OrderCommand;
use Icepay\Payment\Gateway\IcepayClient;
use Icepay\Payment\Service\Icepay\AmountInCents;
use Icepay\Payment\Service\Icepay\RedirectUrl;
use Icepay\Payment\Test\Fakes\FakeConfig;
use Icepay\Payment\Test\Fakes\FakeEncryptor;
use Icepay\Payment\Test\Fakes\FakeHttpClientFactory;
use Icepay\Payment\Test\Fakes\FakeIcepayLogger;
use Icepay\Payment\Test\Fakes\FakeOrder;
use Icepay\Payment\Test\Fakes\FakeOrderPayment;
use Icepay\Payment\Test\Fakes\FakePaymentDataObject;
use Icepay\Payment\Test\Fakes\FakeUrl;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class OrderCommandTest extends TestCase
{
    private const INCREMENT_ID = '000000042';
    private const DIRECT_URL = 'https://ideal.example/pay';
    private const CHECKOUT_URL = 'https://checkout.icepay.com/pay/pi-123';

    #[Test]
    public function itCreatesAnIcepayCheckoutForTheOrderTotalInCents(): void
    {
        $transport = FakeHttpClientFactory::returning($this->checkoutResponse(self::DIRECT_URL));

        $this->command($transport)->execute(['payment' => new FakePaymentDataObject($this->payment(42.5))]);

        $body = $transport->lastRequestBody();
        $this->assertSame(['value' => 4250, 'currency' => 'eur'], $body['amount']);
        $this->assertSame(self::INCREMENT_ID, $body['reference']);
        $this->assertSame(['type' => 'ideal'], $body['paymentMethod']);
        $this->assertSame('https://shop.test/icepay/webhook/process', $body['webhookUrl']);
    }

    #[Test]
    public function itRemembersTheIcepayCheckoutSoTheWebhookAndRefundsCanFindIt(): void
    {
        $payment = $this->payment(42.5);

        $this->command(FakeHttpClientFactory::returning($this->checkoutResponse(self::DIRECT_URL)))
            ->execute(['payment' => new FakePaymentDataObject($payment)]);

        $this->assertSame('pi-123', $payment->getTransactionId());
        $this->assertSame('pi-123', $payment->getAdditionalInformation('icepay_reference'));
    }

    #[Test]
    public function itSendsTheCustomerStraightToThePaymentProviderWhenIcepayOffersADirectLink(): void
    {
        $payment = $this->payment(42.5);

        $this->command(FakeHttpClientFactory::returning($this->checkoutResponse(self::DIRECT_URL)))
            ->execute(['payment' => new FakePaymentDataObject($payment)]);

        $this->assertSame(self::DIRECT_URL, $payment->getAdditionalInformation('icepay_redirect_url'));
    }

    #[Test]
    public function itSendsTheCustomerToTheIcepayCheckoutWhenThereIsNoDirectLink(): void
    {
        $payment = $this->payment(42.5);

        $this->command(FakeHttpClientFactory::returning($this->checkoutResponse(null)))
            ->execute(['payment' => new FakePaymentDataObject($payment)]);

        $this->assertSame(self::CHECKOUT_URL, $payment->getAdditionalInformation('icepay_redirect_url'));
    }

    #[Test]
    public function itShowsTheCustomerWhyIcepayRejectedTheCheckout(): void
    {
        $transport = FakeHttpClientFactory::respondingWithStatus(422, '{"message":"Currency is not supported"}');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Currency is not supported');

        $this->command($transport)->execute(['payment' => new FakePaymentDataObject($this->payment(42.5))]);
    }

    private function command(FakeHttpClientFactory $transport): OrderCommand
    {
        $url = new FakeUrl();

        return new OrderCommand(
            new FakeIcepayLogger(),
            $url,
            new IcepayClient($transport, new HttpFactory(), FakeConfig::withCredentials()),
            new AmountInCents(),
            new RedirectUrl($url, new FakeEncryptor())
        );
    }

    private function payment(float $grandTotal): FakeOrderPayment
    {
        $payment = new FakeOrderPayment('icepay_ideal');
        (new FakeOrder(self::INCREMENT_ID, $payment))
            ->withTotal($grandTotal, 'EUR')
            ->withBillingEmail('customer@example.com');

        return $payment;
    }

    private function checkoutResponse(?string $directUrl): string
    {
        return json_encode([
            'key' => 'pi-123',
            'status' => 'started',
            'reference' => self::INCREMENT_ID,
            'description' => 'Order ' . self::INCREMENT_ID,
            'amount' => ['value' => 4250, 'currency' => 'eur'],
            'links' => ['direct' => $directUrl, 'checkout' => self::CHECKOUT_URL, 'documentation' => ''],
        ], JSON_THROW_ON_ERROR);
    }
}
