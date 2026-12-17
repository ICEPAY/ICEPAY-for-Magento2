<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Fakes;

use Magento\Payment\Gateway\Data\PaymentDataObjectInterface;

final class FakePaymentDataObject implements PaymentDataObjectInterface
{
    public function __construct(
        private readonly FakeOrderPayment $payment,
    ) {}

    public function getOrder()
    {
        throw new \BadMethodCallException('The fake payment data object has no order adapter');
    }

    public function getPayment()
    {
        return $this->payment;
    }
}
