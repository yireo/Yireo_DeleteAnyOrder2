<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Integration\Order;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Magento\TestFramework\Helper\Bootstrap;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Logger\AuditLogger;
use Yireo\DeleteAnyOrder2\Order\OrderDeleter;
use Yireo\DeleteAnyOrder2\Test\Integration\OrderTestTrait;

/**
 * @magentoDbIsolation enabled
 * @magentoAppArea adminhtml
 */
class OrderDeleterTest extends TestCase
{
    use OrderTestTrait;

    private TestHandler $logHandler;

    protected function setUp(): void
    {
        $registry = Bootstrap::getObjectManager()->get(Registry::class);
        $registry->unregister('isSecureArea');
        $registry->register('isSecureArea', true);
    }

    protected function tearDown(): void
    {
        Bootstrap::getObjectManager()->get(Registry::class)->unregister('isSecureArea');
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testDeletesOrderWithRelatedRecordsAndLogsIt(): void
    {
        $orderId = $this->getOrderId();
        $relatedTables = [
            'sales_order_item' => 'order_id',
            'sales_order_address' => 'parent_id',
            'sales_order_payment' => 'parent_id',
        ];
        foreach ($relatedTables as $table => $field) {
            $this->assertGreaterThan(0, $this->countRows($table, $field, $orderId), $table);
        }

        $this->createOrderDeleter()->delete($orderId, AuditLogger::ACTOR_CLI);

        $this->assertFalse($this->orderExists($orderId));
        foreach ($relatedTables + ['sales_order_grid' => 'entity_id'] as $table => $field) {
            $this->assertSame(0, $this->countRows($table, $field, $orderId), $table);
        }

        $this->assertTrue($this->logHandler->hasInfoThatContains('Deleted order'));
        $context = $this->logHandler->getRecords()[0]['context'];
        $this->assertSame(
            ['order_id' => $orderId, 'increment_id' => '100000001', 'actor' => AuditLogger::ACTOR_CLI],
            $context
        );
    }

    public function testUnknownOrderThrowsAndIsNotLogged(): void
    {
        $orderDeleter = $this->createOrderDeleter();

        try {
            $orderDeleter->delete(987654321);
            $this->fail('Expected NoSuchEntityException');
        } catch (NoSuchEntityException $exception) {
            $this->assertFalse($this->logHandler->hasInfoRecords());
        }
    }

    private function createOrderDeleter(): OrderDeleter
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->logHandler = new TestHandler();
        $auditLogger = $objectManager->create(AuditLogger::class, [
            'logger' => new Logger('deleteanyorder-test', [$this->logHandler]),
        ]);

        return $objectManager->create(OrderDeleter::class, ['auditLogger' => $auditLogger]);
    }

    private function countRows(string $table, string $field, int $orderId): int
    {
        $resourceConnection = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resourceConnection->getConnection();
        $select = $connection->select()
            ->from($resourceConnection->getTableName($table), ['COUNT(*)'])
            ->where($field . ' = ?', $orderId);

        return (int)$connection->fetchOne($select);
    }
}
