<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Fakes;

use Icepay\Payment\Service\GetOrderByIncrementId;
use Magento\Framework\Exception\NotFoundException;
use Magento\Sales\Api\Data\OrderInterface;

final class FakeGetOrderByIncrementId extends GetOrderByIncrementId
{
    private array $orders;

    public function __construct(OrderInterface ...$orders)
    {
        $this->orders = array_combine(
            array_map(static fn (OrderInterface $order): string => (string) $order->getIncrementId(), $orders),
            $orders
        );
    }

    public function execute(string $incrementId): OrderInterface
    {
        return $this->orders[$incrementId] ?? throw new NotFoundException(__('Order not found'));
    }
}
