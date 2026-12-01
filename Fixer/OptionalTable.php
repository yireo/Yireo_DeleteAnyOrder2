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
}
