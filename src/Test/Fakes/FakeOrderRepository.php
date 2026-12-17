<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Fakes;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

final class FakeOrderRepository implements OrderRepositoryInterface
{
    private array $savedOrders = [];

    public function getList(SearchCriteriaInterface $searchCriteria)
    {
        throw new \BadMethodCallException('The fake order repository cannot search');
    }

    public function get($id)
    {
        throw new \BadMethodCallException('The fake order repository cannot load orders');
    }

    public function delete(OrderInterface $entity)
    {
        throw new \BadMethodCallException('The fake order repository cannot delete orders');
    }

    public function save(OrderInterface $entity)
    {
        $this->savedOrders[] = $entity;

        return $entity;
    }

    public function saveCount(): int
    {
        return count($this->savedOrders);
    }
}
