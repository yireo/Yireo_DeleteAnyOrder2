<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Integration\Fixer;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Registry;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Fixer\Fixer;
use Yireo\DeleteAnyOrder2\Fixer\OptionalTable;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesCreditmemoGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesInvoiceGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesOrderGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesShipmentGridArchive;
use Yireo\DeleteAnyOrder2\Order\OrderDeleter;
use Yireo\DeleteAnyOrder2\Test\Integration\OrderTestTrait;

/**
 * @magentoDbIsolation enabled
 * @magentoAppArea adminhtml
 */
class SalesArchiveAbsentTest extends TestCase
{
    use OrderTestTrait;

    private const ARCHIVE_TABLE_CLASSES = [
        SalesOrderGridArchive::class,
        SalesInvoiceGridArchive::class,
        SalesShipmentGridArchive::class,
        SalesCreditmemoGridArchive::class,
    ];

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testArchiveTablesAreSkippedWhenMissing(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $connection = $objectManager->get(ResourceConnection::class)->getConnection();

        foreach (self::ARCHIVE_TABLE_CLASSES as $tableClass) {
            $table = $objectManager->create($tableClass);
            $this->assertInstanceOf(OptionalTable::class, $table);
            $this->assertFalse($connection->isTableExists($table->getTableName()), $tableClass);
            $this->assertFalse($table->isAvailable(), $tableClass);
            $this->assertSame(0, $table->deleteByOrderId($this->getOrderId()), $tableClass);
        }

        $tableClasses = array_map(fn ($table) => get_class($table), $objectManager->create(Fixer::class)->getTables());
        $this->assertEmpty(array_intersect(self::ARCHIVE_TABLE_CLASSES, $tableClasses));

        $orderId = $this->getOrderId();
        $registry = $objectManager->get(Registry::class);
        $registry->unregister('isSecureArea');
        $registry->register('isSecureArea', true);
        $objectManager->create(OrderDeleter::class)->delete($orderId);
        $registry->unregister('isSecureArea');

        $this->assertFalse($this->orderExists($orderId));
    }
}
