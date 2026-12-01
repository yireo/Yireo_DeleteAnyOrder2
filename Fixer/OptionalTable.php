<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Fixer;

abstract class OptionalTable extends AbstractTable
{
    private ?bool $available = null;

    public function isAvailable(): bool
    {
        if ($this->available === null) {
            $this->available = $this->resourceConnection->getConnection()->isTableExists($this->getTableName());
        }

        return $this->available;
    }

    public function deleteByOrderId(int $orderId): int
    {
        if ($orderId < 1 || !$this->isAvailable()) {
            return 0;
        }

        $connection = $this->resourceConnection->getConnection();
        return $connection->delete(
            $this->getTableName(),
            [$connection->quoteIdentifier($this->getOrderIdField()) . ' = ?' => $orderId]
        );
    }
}
