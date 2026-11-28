<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Fixer\Table;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Fixer\Table\InventoryReservation;
use Yireo\DeleteAnyOrder2\Inventory\SalabilityUpdater;

class InventoryReservationTest extends TestCase
{
    public function testDeleteByInvalidOrderIdDoesNotTouchDatabase(): void
    {
        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->expects($this->never())->method('getConnection');

        $inventoryReservation = new InventoryReservation($resourceConnection, $this->createMock(SalabilityUpdater::class));
        $this->assertSame(0, $inventoryReservation->deleteByOrderId(0));
        $this->assertSame(0, $inventoryReservation->deleteByOrderId(-1));
    }

    public function testDeleteByOrderIdWithoutReservationTableDoesNothing(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects($this->once())->method('isTableExists')->willReturn(false);
        $connection->expects($this->never())->method('select');
        $connection->expects($this->never())->method('delete');

        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        $inventoryReservation = new InventoryReservation($resourceConnection, $this->createMock(SalabilityUpdater::class));
        $this->assertFalse($inventoryReservation->isAvailable());
        $this->assertSame(0, $inventoryReservation->deleteByOrderId(42));
    }

    public function testDeleteByEmptyPrimaryKeysDoesNothing(): void
    {
        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->expects($this->never())->method('getConnection');

        $salabilityUpdater = $this->createMock(SalabilityUpdater::class);
        $salabilityUpdater->expects($this->never())->method('execute');

        $inventoryReservation = new InventoryReservation($resourceConnection, $salabilityUpdater);
        $this->assertSame(0, $inventoryReservation->deleteByPrimaryKeys([]));
    }

    public function testDeleteByPrimaryKeysUpdatesSalabilityPerStock(): void
    {
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();

        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('quoteIdentifier')->willReturnArgument(0);
        $connection->method('fetchAll')->willReturn([
            ['stock_id' => '1', 'sku' => 'sku-a'],
            ['stock_id' => '1', 'sku' => 'sku-b'],
            ['stock_id' => '2', 'sku' => 'sku-a'],
        ]);
        $connection->expects($this->once())->method('delete')
            ->with('inventory_reservation', ['reservation_id IN (?)' => [1, 2, 3]])
            ->willReturn(3);

        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        $salabilityUpdater = $this->createMock(SalabilityUpdater::class);
        $salabilityUpdater->expects($this->once())->method('execute')
            ->with([1 => ['sku-a', 'sku-b'], 2 => ['sku-a']]);

        $inventoryReservation = new InventoryReservation($resourceConnection, $salabilityUpdater);
        $this->assertSame(3, $inventoryReservation->deleteByPrimaryKeys(['1', '2', '3']));
    }
}
