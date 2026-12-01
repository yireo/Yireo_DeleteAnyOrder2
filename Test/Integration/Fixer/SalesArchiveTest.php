<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Integration\Fixer;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Registry;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Fixer\Fixer;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesCreditmemoGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesInvoiceGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesOrderGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesShipmentGridArchive;
use Yireo\DeleteAnyOrder2\Observer\Order\Delete\Cleanup;
use Yireo\DeleteAnyOrder2\Order\OrderDeleter;
use Yireo\DeleteAnyOrder2\Test\Integration\OrderTestTrait;

/**
 * @magentoDbIsolation enabled
 * @magentoAppArea adminhtml
 */
class SalesArchiveTest extends TestCase
{
    use OrderTestTrait;

    private const ORPHAN_ORDER_ID = 987654321;

    private const ARCHIVE_TABLES = [
        'magento_sales_order_grid_archive' => ['sales_order_grid', 'entity_id'],
        'magento_sales_invoice_grid_archive' => ['sales_invoice_grid', 'order_id'],
        'magento_sales_shipment_grid_archive' => ['sales_shipment_grid', 'order_id'],
        'magento_sales_creditmemo_grid_archive' => ['sales_creditmemo_grid', 'order_id'],
    ];

    public static function setUpBeforeClass(): void
    {
        $resourceConnection = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resourceConnection->getConnection();
        foreach (self::ARCHIVE_TABLES as $archiveTable => [$gridTable]) {
            $connection->query(sprintf(
                'CREATE TABLE IF NOT EXISTS %s LIKE %s',
                $connection->quoteIdentifier($resourceConnection->getTableName($archiveTable)),
                $connection->quoteIdentifier($resourceConnection->getTableName($gridTable))
            ));
        }

        self::resetSharedInstances($connection);
    }

    public static function tearDownAfterClass(): void
    {
        $resourceConnection = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resourceConnection->getConnection();
        foreach (array_keys(self::ARCHIVE_TABLES) as $archiveTable) {
            $connection->dropTable($resourceConnection->getTableName($archiveTable));
        }

        self::resetSharedInstances($connection);
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testFixerRemovesOnlyOrphanArchiveRows(): void
    {
        $orderId = $this->getOrderId();
        $this->addArchiveRows($orderId, 1);
        $this->addArchiveRows(self::ORPHAN_ORDER_ID, 2);

        $fixer = Bootstrap::getObjectManager()->create(Fixer::class);
        $tableNames = array_map(fn ($table) => $table->getTableName(), $fixer->getTables());
        foreach (array_keys(self::ARCHIVE_TABLES) as $archiveTable) {
            $this->assertContains($this->getTableName($archiveTable), $tableNames);
        }

        $deletedRows = $fixer->fix(function () {
        });

        foreach (self::ARCHIVE_TABLES as $archiveTable => [, $orderIdField]) {
            $this->assertSame(1, $deletedRows[$this->getTableName($archiveTable)] ?? 0, $archiveTable);
            $this->assertSame(0, $this->countArchiveRows($archiveTable, $orderIdField, self::ORPHAN_ORDER_ID));
            $this->assertSame(1, $this->countArchiveRows($archiveTable, $orderIdField, $orderId), $archiveTable);
        }
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testDeletingOrderRemovesItsArchiveRows(): void
    {
        $orderId = $this->getOrderId();
        $this->addArchiveRows($orderId, 1);
        $this->addArchiveRows(self::ORPHAN_ORDER_ID, 2);

        $registry = Bootstrap::getObjectManager()->get(Registry::class);
        $registry->unregister('isSecureArea');
        $registry->register('isSecureArea', true);
        Bootstrap::getObjectManager()->create(OrderDeleter::class)->delete($orderId);
        $registry->unregister('isSecureArea');

        $this->assertFalse($this->orderExists($orderId));
        foreach (self::ARCHIVE_TABLES as $archiveTable => [, $orderIdField]) {
            $this->assertSame(0, $this->countArchiveRows($archiveTable, $orderIdField, $orderId), $archiveTable);
            $this->assertSame(
                1,
                $this->countArchiveRows($archiveTable, $orderIdField, self::ORPHAN_ORDER_ID),
                $archiveTable
            );
        }
    }

    private function addArchiveRows(int $orderId, int $offset): void
    {
        $connection = $this->getConnection();
        $entityId = self::ORPHAN_ORDER_ID + $offset;
        $rows = [
            'magento_sales_order_grid_archive' => ['entity_id' => $orderId, 'increment_id' => 'archive' . $offset],
            'magento_sales_invoice_grid_archive' => ['entity_id' => $entityId, 'order_id' => $orderId],
            'magento_sales_shipment_grid_archive' => [
                'entity_id' => $entityId,
                'order_id' => $orderId,
                'order_increment_id' => 'archive' . $offset,
                'customer_name' => 'Archived',
            ],
            'magento_sales_creditmemo_grid_archive' => [
                'entity_id' => $entityId,
                'order_id' => $orderId,
                'customer_name' => 'Archived',
            ],
        ];

        foreach ($rows as $archiveTable => $row) {
            $connection->insert($this->getTableName($archiveTable), $row);
        }
    }

    private function countArchiveRows(string $archiveTable, string $orderIdField, int $orderId): int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTableName($archiveTable), ['COUNT(*)'])
            ->where($connection->quoteIdentifier($orderIdField) . ' = ?', $orderId);

        return (int)$connection->fetchOne($select);
    }

    private function getConnection(): AdapterInterface
    {
        return Bootstrap::getObjectManager()->get(ResourceConnection::class)->getConnection();
    }

    private function getTableName(string $table): string
    {
        return Bootstrap::getObjectManager()->get(ResourceConnection::class)->getTableName($table);
    }

    private static function resetSharedInstances(AdapterInterface $connection): void
    {
        $connection->resetDdlCache();

        $objectManager = Bootstrap::getObjectManager();
        if (!$objectManager instanceof ObjectManager) {
            return;
        }

        $classes = [
            Cleanup::class,
            Fixer::class,
            SalesOrderGridArchive::class,
            SalesInvoiceGridArchive::class,
            SalesShipmentGridArchive::class,
            SalesCreditmemoGridArchive::class,
        ];
        foreach ($classes as $class) {
            $objectManager->removeSharedInstance($class);
        }
    }
}
