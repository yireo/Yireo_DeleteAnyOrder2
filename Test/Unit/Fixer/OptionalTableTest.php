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

        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnCallback(fn (string $table) => 'prefix_' . $table);

        $table = new class($resourceConnection) extends OptionalTable {
            protected string $tableName = 'optional_table';
        };

        $this->assertSame($tableExists, $table->isAvailable());
        $this->assertSame($tableExists, $table->isAvailable());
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
}
