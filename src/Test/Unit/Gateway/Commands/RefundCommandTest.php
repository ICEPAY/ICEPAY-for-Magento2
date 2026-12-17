<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Unit\Gateway\Commands;

use GuzzleHttp\Psr7\HttpFactory;
use Icepay\Payment\Gateway\Commands\RefundCommand;
use Icepay\Payment\Gateway\IcepayClient;
use Icepay\Payment\Service\Icepay\AmountInCents;
use Icepay\Payment\Test\Fakes\FakeConfig;
use Icepay\Payment\Test\Fakes\FakeHttpClientFactory;
use Icepay\Payment\Test\Fakes\FakeIcepayLogger;
use Icepay\Payment\Test\Fakes\FakeOrderPayment;
use Icepay\Payment\Test\Fakes\FakePaymentDataObject;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class RefundCommandTest extends TestCase
{
    private const REFUND_RESPONSE = '{"key":"rf-456","status":"pending","reference":"Refund for invoice #000000007",'
        . '"description":"Refund for invoice #000000007","amount":{"value":1000,"currency":"eur"}}';

    #[Test]
    public function itRefundsTheAmountInCentsOnTheIcepayCheckoutOfTheOrder(): void
    {
        $transport = FakeHttpClientFactory::returning(self::REFUND_RESPONSE);

        $this->command($transport)->execute(['amount' => '10.00', 'payment' => $this->paymentDataObject()]);

        $this->assertSame(
            'https://checkout.icepay.com/api/payments/pi-123/refund',
            (string) $transport->lastRequest()->getUri()
        );
        $this->assertSame(1000, $transport->lastRequestBody()['amount']['value']);
        $this->assertSame('Refund for invoice #000000007', $transport->lastRequestBody()['reference']);
    }

    #[Test]
    public function itRoundsAFractionalRefundAmountToWholeCents(): void
    {
        $transport = FakeHttpClientFactory::returning(self::REFUND_RESPONSE);

        $this->command($transport)->execute(['amount' => '19.99', 'payment' => $this->paymentDataObject()]);

        $this->assertSame(1999, $transport->lastRequestBody()['amount']['value']);
    }

    #[Test]
    public function itStoresTheIcepayRefundKeyAsTheTransaction(): void
    {
        $payment = (new FakeOrderPayment('icepay_ideal'))->withRefundForInvoice('000000007');
        $payment->setAdditionalInformation('icepay_reference', 'pi-123');

        $this->command(FakeHttpClientFactory::returning(self::REFUND_RESPONSE))
            ->execute(['amount' => '10.00', 'payment' => new FakePaymentDataObject($payment)]);

        $this->assertSame('rf-456', $payment->getTransactionId());
    }

    #[Test]
    public function itTellsTheAdminWhyIcepayRejectedTheRefund(): void
    {
        $transport = FakeHttpClientFactory::respondingWithStatus(422, '{"message":"Amount exceeds the paid amount"}');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Unable to refund the payment: Amount exceeds the paid amount');

        $this->command($transport)->execute(['amount' => '999.00', 'payment' => $this->paymentDataObject()]);
    }

    private function command(FakeHttpClientFactory $transport): RefundCommand
    {
        return new RefundCommand(
            new FakeIcepayLogger(),
            new IcepayClient($transport, new HttpFactory(), FakeConfig::withCredentials()),
            new AmountInCents()
        );
    }

    private function paymentDataObject(): FakePaymentDataObject
    {
        $payment = (new FakeOrderPayment('icepay_ideal'))->withRefundForInvoice('000000007');
        $payment->setAdditionalInformation('icepay_reference', 'pi-123');

        return new FakePaymentDataObject($payment);
    }
}
