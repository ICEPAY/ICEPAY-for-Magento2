<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Fakes;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Address;

final class FakeOrder extends Order
{
    private bool $isCanceled = false;
    private ?Address $billingAddress = null;

    public function __construct(string $incrementId, FakeOrderPayment $payment)
    {
        $this->setData(OrderInterface::INCREMENT_ID, $incrementId);
        $this->setData(OrderInterface::PAYMENT, $payment);
        $payment->withOrder($this);
    }

    public function inState(string $state): self
    {
        $this->setState($state);

        return $this;
    }

    public function withTotal(float $grandTotal, string $currencyCode): self
    {
        $this->setData(OrderInterface::GRAND_TOTAL, $grandTotal);
        $this->setData(OrderInterface::ORDER_CURRENCY_CODE, $currencyCode);

        return $this;
    }

    public function withBillingEmail(string $email): self
    {
        $address = (new \ReflectionClass(Address::class))->newInstanceWithoutConstructor();
        $address->setData('email', $email);
        $this->billingAddress = $address;

        return $this;
    }

    public function getBillingAddress(): ?Address
    {
        return $this->billingAddress;
    }

    public function cancel(): self
    {
        $this->isCanceled = true;
        $this->setState(Order::STATE_CANCELED);

        return $this;
    }

    public function isCanceled(): bool
    {
        return $this->isCanceled;
    }
}
