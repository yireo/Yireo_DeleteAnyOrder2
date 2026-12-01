<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Fixer;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Fixer\OptionalTable;

class OptionalTableTest extends TestCase
{
    #[DataProvider('getTableExistsValues')]
    public function testIsAvailableChecksTableExistenceOnce(bool $tableExists): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects($this->once())
            ->method('isTableExists')
            ->with('prefix_optional_table')
            ->willReturn($tableExists);

        $table = $this->createTable($this->createResourceConnection($connection));

        $this->assertSame($tableExists, $table->isAvailable());
        $this->assertSame($tableExists, $table->isAvailable());
    }

    public function testDeleteByInvalidOrderIdDoesNotTouchDatabase(): void
    {
        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->expects($this->never())->method('getConnection');

        $table = $this->createTable($resourceConnection);
        $this->assertSame(0, $table->deleteByOrderId(0));
        $this->assertSame(0, $table->deleteByOrderId(-1));
    }

    public function testDeleteByOrderIdWithoutTableDoesNothing(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('isTableExists')->willReturn(false);
        $connection->expects($this->never())->method('delete');

        $this->assertSame(0, $this->createTable($this->createResourceConnection($connection))->deleteByOrderId(42));
    }

    public function testDeleteByOrderIdDeletesRowsOfOrder(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('isTableExists')->willReturn(true);
        $connection->method('quoteIdentifier')->willReturnCallback(fn (string $field) => '`' . $field . '`');
        $connection->expects($this->once())
            ->method('delete')
            ->with('prefix_optional_table', ['`order_id` = ?' => 42])
            ->willReturn(3);

        $this->assertSame(3, $this->createTable($this->createResourceConnection($connection))->deleteByOrderId(42));
    }

    /**
     * @return array<string, array{0: bool}>
     */
    public static function getTableExistsValues(): array
    {
        return [
            'table exists' => [true],
            'table missing' => [false],
        ];
    }

    private function createResourceConnection(AdapterInterface $connection): ResourceConnection
    {
        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnCallback(fn (string $table) => 'prefix_' . $table);

        return $resourceConnection;
    }

    private function createTable(ResourceConnection $resourceConnection): OptionalTable
    {
        return new class($resourceConnection) extends OptionalTable {
            protected string $tableName = 'optional_table';
            protected string $orderIdField = 'order_id';
        };
    }
}
