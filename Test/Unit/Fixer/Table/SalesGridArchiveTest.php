<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Fixer\Table;

use Magento\Framework\App\ResourceConnection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Fixer\OptionalTable;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesCreditmemoGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesInvoiceGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesOrderGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesShipmentGridArchive;

class SalesGridArchiveTest extends TestCase
{
    #[DataProvider('getArchiveTables')]
    public function testArchiveTableDefinition(string $tableClass, string $tableName, string $orderIdField): void
    {
        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        $table = new $tableClass($resourceConnection);
        $this->assertInstanceOf(OptionalTable::class, $table);
        $this->assertSame($tableName, $table->getTableName());
        $this->assertSame($orderIdField, $table->getOrderIdField());
    }

    /**
     * @return array<string, array{0: class-string<OptionalTable>, 1: string, 2: string}>
     */
    public static function getArchiveTables(): array
    {
        return [
            'order grid' => [SalesOrderGridArchive::class, 'magento_sales_order_grid_archive', 'entity_id'],
            'invoice grid' => [SalesInvoiceGridArchive::class, 'magento_sales_invoice_grid_archive', 'order_id'],
            'shipment grid' => [SalesShipmentGridArchive::class, 'magento_sales_shipment_grid_archive', 'order_id'],
            'creditmemo grid' => [
                SalesCreditmemoGridArchive::class,
                'magento_sales_creditmemo_grid_archive',
                'order_id',
            ],
        ];
    }
}
