<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Integration;

use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use Yireo\DeleteAnyOrder2\Fixer\Fixer;

trait OrphanFixture
{
    private static int $orphanOrderId = 987654321;

    /**
     * @return array<string, array{0: string, 1: array<string, int|string>}>
     */
    public static function getOrphanRows(): array
    {
        $orphanOrderId = self::$orphanOrderId;

        return [
            'sales_order_grid' => ['sales_order_grid', ['entity_id' => $orphanOrderId, 'increment_id' => 'orphan']],
            'sales_invoice_grid' => ['sales_invoice_grid', ['entity_id' => $orphanOrderId, 'order_id' => $orphanOrderId]],
            'sales_shipment_grid' => ['sales_shipment_grid', [
                'entity_id' => $orphanOrderId,
                'order_id' => $orphanOrderId,
                'order_increment_id' => 'orphan',
                'customer_name' => 'Orphan',
            ]],
        ];
    }

    private function addOrphan(string $table = 'sales_order_grid', ?array $row = null): void
    {
        $row = $row ?? self::getOrphanRows()['sales_order_grid'][1];
        $resourceConnection = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resourceConnection->getConnection();
        $tableName = $resourceConnection->getTableName($table);
        $connection->delete($tableName, ['entity_id = ?' => $row['entity_id']]);
        $connection->insert($tableName, $row);
    }

    private function orphanExists(string $table = 'sales_order_grid'): bool
    {
        $resourceConnection = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resourceConnection->getConnection();
        $select = $connection->select()
            ->from($resourceConnection->getTableName($table), ['entity_id'])
            ->where('entity_id = ?', self::$orphanOrderId);

        return (bool)$connection->fetchOne($select);
    }

    private function resetFixer(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        if ($objectManager instanceof ObjectManager) {
            $objectManager->removeSharedInstance(Fixer::class);
            $objectManager->removeSharedInstance(Fixer\Proxy::class);
        }
    }

    private function deleteAllOrders(): void
    {
        $resourceConnection = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $resourceConnection->getConnection()->delete($resourceConnection->getTableName('sales_order'));
    }
}
