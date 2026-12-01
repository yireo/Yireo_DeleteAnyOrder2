<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Observer\Order\Delete;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Yireo\DeleteAnyOrder2\Fixer\OptionalTable;
use Yireo\DeleteAnyOrder2\Fixer\Table\InventoryReservation;

class Cleanup implements ObserverInterface
{
    /**
     * @param InventoryReservation $inventoryReservation
     * @param OptionalTable[] $tables
     */
    public function __construct(
        private readonly InventoryReservation $inventoryReservation,
        private readonly array $tables = []
    ) {
    }

    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getData('order');
        if (!$order instanceof OrderInterface) {
            return;
        }

        $orderId = (int)$order->getEntityId();
        $this->inventoryReservation->deleteByOrderId($orderId, (string)$order->getIncrementId());

        foreach ($this->tables as $table) {
            if ($table instanceof OptionalTable) {
                $table->deleteByOrderId($orderId);
            }
        }
    }
}
