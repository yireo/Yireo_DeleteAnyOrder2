<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Fixer;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Fixer\AbstractTable;
use Yireo\DeleteAnyOrder2\Fixer\DataProvider\OrderId as OrderIdProvider;
use Yireo\DeleteAnyOrder2\Fixer\DataProvider\Table as TableProvider;
use Yireo\DeleteAnyOrder2\Fixer\Fixer;
use Yireo\DeleteAnyOrder2\Fixer\TableFactory;

class FixerTest extends TestCase
{
    private AdapterInterface&MockObject $connection;

    protected function setUp(): void
    {
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();

        $this->connection = $this->createMock(AdapterInterface::class);
        $this->connection->method('select')->willReturn($select);
    }

    public function testGetTablesSkipsUnavailableTables(): void
    {
        $available = $this->createTable('available');
        $unavailable = $this->createTable('unavailable', false);

        $fixer = $this->createFixer(true, ['available' => $available, 'unavailable' => $unavailable]);

        $this->assertSame([$available], $fixer->getTables());
    }

    public function testFixWithoutOrdersReportsAndDeletesNothing(): void
    {
        $table = $this->createTable('sales_order_grid');
        $table->expects($this->never())->method('deleteByPrimaryKeys');
        $this->connection->expects($this->never())->method('delete');

        $messages = [];
        $result = $this->createFixer(false, ['grid' => $table])->fix(function (string $message) use (&$messages) {
            $messages[] = $message;
        });

        $this->assertSame([], $result);
        $this->assertSame(['No orders to clean up'], $messages);
    }

    public function testAnalyseWithoutOrdersReportsIt(): void
    {
        $this->connection->expects($this->never())->method('fetchOne');

        $messages = [];
        $this->createFixer(false, ['grid' => $this->createTable('sales_order_grid')])
            ->analyse(function (string $message) use (&$messages) {
                $messages[] = $message;
            });

        $this->assertSame(['No orders to clean up'], $messages);
    }

    public function testOrphansCountIsZeroWithoutOrders(): void
    {
        $this->connection->expects($this->never())->method('fetchOne');
        $fixer = $this->createFixer(false, []);

        $this->assertSame(0, $fixer->getOrphansCountPerTable($this->createTable('sales_order_grid')));
    }

    public function testAnalyseReportsOrphansPerTable(): void
    {
        $this->connection->method('fetchOne')->willReturnOnConsecutiveCalls('3', '0');

        $messages = [];
        $this->createFixer(true, [
            'grid' => $this->createTable('sales_order_grid'),
            'item' => $this->createTable('sales_order_item'),
        ])->analyse(function (string $message) use (&$messages) {
            $messages[] = $message;
        });

        $this->assertSame([
            'Found 3 order orphans in sales_order_grid',
            'Found 0 order orphans in sales_order_item',
        ], $messages);
    }

    public function testFixDeletesOrphansPerTable(): void
    {
        $this->connection->expects($this->once())->method('delete')
            ->with('sales_order_grid', $this->anything())
            ->willReturn(2);

        $messages = [];
        $result = $this->createFixer(true, ['grid' => $this->createTable('sales_order_grid')], 1)
            ->fix(function (string $message) use (&$messages) {
                $messages[] = $message;
            });

        $this->assertSame(['sales_order_grid' => 2], $result);
        $this->assertSame([
            'Deleted 2 rows from sales_order_grid',
            'Removed all orders orphans in sales_order_grid',
        ], $messages);
    }

    public function testFixDeletesByPrimaryKeyInChunks(): void
    {
        $this->connection->expects($this->never())->method('delete');
        $this->connection->method('fetchCol')->willReturn(array_map('strval', range(1, 2500)));

        $chunkSizes = [];
        $table = $this->createTable('inventory_reservation', true, 'reservation_id');
        $table->expects($this->exactly(3))->method('deleteByPrimaryKeys')
            ->willReturnCallback(function (array $ids) use (&$chunkSizes) {
                $this->assertSame(array_map('intval', $ids), $ids);
                $chunkSizes[] = count($ids);
                return count($ids);
            });

        $result = $this->createFixer(true, ['reservation' => $table])->fix(function () {
        });

        $this->assertSame([1000, 1000, 500], $chunkSizes);
        $this->assertSame(['inventory_reservation' => 2500], $result);
    }

    private function createTable(string $tableName, bool $available = true, string $primaryKey = ''): AbstractTable&MockObject
    {
        $table = $this->createMock(AbstractTable::class);
        $table->method('getTableName')->willReturn($tableName);
        $table->method('isAvailable')->willReturn($available);
        $table->method('getPrimaryKeyField')->willReturn($primaryKey);
        $table->method('getOrphanConditions')->willReturn(['order_id IS NOT NULL']);
        $table->method('getConditions')->willReturn([]);

        return $table;
    }

    /**
     * @param bool $hasOrders
     * @param AbstractTable[] $tables
     * @param int $verbosity
     * @return Fixer
     */
    private function createFixer(bool $hasOrders, array $tables, int $verbosity = 0): Fixer
    {
        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($this->connection);

        $orderIdProvider = $this->createMock(OrderIdProvider::class);
        $orderIdProvider->method('hasOrders')->willReturn($hasOrders);

        $tableProvider = $this->createMock(TableProvider::class);
        $tableProvider->method('getTableClasses')->willReturn(array_keys($tables));

        $tableFactory = $this->createMock(TableFactory::class);
        $tableFactory->method('create')->willReturnCallback(fn (string $tableClass) => $tables[$tableClass]);

        return new Fixer($resourceConnection, $orderIdProvider, $tableProvider, $tableFactory, $verbosity);
    }
}
