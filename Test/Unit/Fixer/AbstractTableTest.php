<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Fixer;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesOrderAddress;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesOrderGrid;

class AbstractTableTest extends TestCase
{
    public function testTableNameAndOrderIdExpression(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('quoteIdentifier')
            ->willReturnCallback(fn ($identifier) => '`' . implode('`.`', (array)$identifier) . '`');

        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnCallback(fn (string $table) => 'prefix_' . $table);

        $table = new SalesOrderAddress($resourceConnection);

        $this->assertTrue($table->isAvailable());
        $this->assertSame('parent_id', $table->getOrderIdField());
        $this->assertSame('prefix_sales_order_address', $table->getTableName());
        $this->assertSame('`prefix_sales_order_address`.`parent_id`', $table->getOrderIdExpression());
        $this->assertSame([], $table->getConditions());
    }

    public function testDeleteByPrimaryKeysWithoutPrimaryKeyDeletesNothing(): void
    {
        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->expects($this->never())->method('getConnection');

        $table = new SalesOrderGrid($resourceConnection);

        $this->assertSame('', $table->getPrimaryKeyField());
        $this->assertSame(0, $table->deleteByPrimaryKeys([1, 2, 3]));
    }
}
