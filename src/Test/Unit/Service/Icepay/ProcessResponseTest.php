<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Unit\Service\Icepay;

use ICEPAY\Checkout\Models\Response\Checkout;
use Icepay\Payment\Service\Icepay\ProcessResponse;
use Icepay\Payment\Test\Fakes\FakeGetOrderByIncrementId;
use Icepay\Payment\Test\Fakes\FakeLogger;
use Icepay\Payment\Test\Fakes\FakeOrder;
use Icepay\Payment\Test\Fakes\FakeOrderPayment;
use Icepay\Payment\Test\Fakes\FakeOrderRepository;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ProcessResponseTest extends TestCase
{
    private const INCREMENT_ID = '000000042';

    #[Test]
    public function itCapturesTheAmountInMajorUnitsWhenThePaymentIsCompleted(): void
    {
        $payment = new FakeOrderPayment('icepay_ideal');
        $order = new FakeOrder(self::INCREMENT_ID, $payment);

        $this->processResponse($order)->execute($this->checkout('completed', 1999));

        $this->assertSame([19.99], $payment->capturedAmounts());
    }

    #[Test]
    public function itMovesACompletedOrderToProcessingWithTheIcepayKeyAsTransaction(): void
    {
        $payment = new FakeOrderPayment('icepay_ideal');
        $order = (new FakeOrder(self::INCREMENT_ID, $payment))->inState(Order::STATE_PENDING_PAYMENT);
        $repository = new FakeOrderRepository();

        $this->processResponse($order, $repository)->execute($this->checkout('completed', 1999));

        $this->assertSame(Order::STATE_PROCESSING, $order->getState());
        $this->assertSame('pi-123', $payment->getTransactionId());
        $this->assertSame('EUR', $payment->getCurrencyCode());
        $this->assertSame(1, $repository->saveCount());
    }

    #[Test]
    public function itDoesNotCaptureTwiceWhenTheOrderIsAlreadyProcessing(): void
    {
        $payment = new FakeOrderPayment('icepay_ideal');
        $order = (new FakeOrder(self::INCREMENT_ID, $payment))->inState(Order::STATE_PROCESSING);
        $repository = new FakeOrderRepository();

        $this->processResponse($order, $repository)->execute($this->checkout('completed', 1999));

        $this->assertSame([], $payment->capturedAmounts());
        $this->assertSame(0, $repository->saveCount());
    }

    #[Test]
    #[DataProvider('unsuccessfulStatuses')]
    public function itCancelsTheOrderWhenThePaymentDidNotSucceed(string $status): void
    {
        $payment = new FakeOrderPayment('icepay_ideal');
        $order = (new FakeOrder(self::INCREMENT_ID, $payment))->inState(Order::STATE_PENDING_PAYMENT);
        $repository = new FakeOrderRepository();

        $this->processResponse($order, $repository)->execute($this->checkout($status, 1999));

        $this->assertTrue($order->isCanceled());
        $this->assertSame([], $payment->capturedAmounts());
        $this->assertSame(1, $repository->saveCount());
    }

    public static function unsuccessfulStatuses(): array
    {
        return [
            'expired' => ['expired'],
            'cancelled' => ['cancelled'],
        ];
    }

    #[Test]
    public function itLeavesTheOrderAloneWhenIcepaySendsAStatusItDoesNotKnow(): void
    {
        $payment = new FakeOrderPayment('icepay_ideal');
        $order = (new FakeOrder(self::INCREMENT_ID, $payment))->inState(Order::STATE_PENDING_PAYMENT);
        $repository = new FakeOrderRepository();
        $logger = new FakeLogger();

        $this->processResponse($order, $repository, $logger)->execute($this->checkout('refunded-by-magic', 1999));

        $this->assertFalse($order->isCanceled());
        $this->assertSame(Order::STATE_PENDING_PAYMENT, $order->getState());
        $this->assertSame(0, $repository->saveCount());
        $this->assertCount(1, $logger->warningMessages());
    }

    private function processResponse(
        FakeOrder $order,
        ?FakeOrderRepository $repository = null,
        ?FakeLogger $logger = null,
    ): ProcessResponse {
        return new ProcessResponse(
            new FakeGetOrderByIncrementId($order),
            $repository ?? new FakeOrderRepository(),
            $logger ?? new FakeLogger()
        );
    }

    private function checkout(string $status, int $amountInCents): Checkout
    {
        return Checkout::fromArray([
            'key' => 'pi-123',
            'status' => $status,
            'reference' => self::INCREMENT_ID,
            'description' => 'Order ' . self::INCREMENT_ID,
            'amount' => ['value' => $amountInCents, 'currency' => 'eur'],
        ]);
    }
}
