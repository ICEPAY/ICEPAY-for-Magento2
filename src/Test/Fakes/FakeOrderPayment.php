<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Fakes;

use Magento\Sales\Api\Data\OrderPaymentInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Payment;

final class FakeOrderPayment extends Payment
{
    private ?Order $fakeOrder = null;
    private array $fakeAdditionalInformation = [];
    private array $capturedAmounts = [];

    public function __construct(string $methodCode)
    {
        $this->setData(OrderPaymentInterface::METHOD, $methodCode);
    }

    public function withOrder(Order $order): self
    {
        $this->fakeOrder = $order;

        return $this;
    }

    public function withRefundForInvoice(string $invoiceIncrementId): self
    {
        $invoice = (new \ReflectionClass(Invoice::class))->newInstanceWithoutConstructor();
        $invoice->setData('increment_id', $invoiceIncrementId);

        $creditmemo = (new \ReflectionClass(Creditmemo::class))->newInstanceWithoutConstructor();
        $creditmemo->setInvoice($invoice);

        $this->setData('creditmemo', $creditmemo);

        return $this;
    }

    public function getOrder(): ?Order
    {
        return $this->fakeOrder;
    }

    public function getAdditionalInformation($key = null)
    {
        if ($key === null) {
            return $this->fakeAdditionalInformation;
        }

        return $this->fakeAdditionalInformation[$key] ?? null;
    }

    public function setAdditionalInformation($key, $value = null): self
    {
        $this->fakeAdditionalInformation[$key] = $value;

        return $this;
    }

    public function registerCaptureNotification($amount, $skipFraudDetection = false): self
    {
        $this->capturedAmounts[] = $amount;

        return $this;
    }

    public function capturedAmounts(): array
    {
        return $this->capturedAmounts;
    }
}
