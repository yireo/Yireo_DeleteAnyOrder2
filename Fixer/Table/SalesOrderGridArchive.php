<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Fixer\Table;

use Yireo\DeleteAnyOrder2\Fixer\OptionalTable;

class SalesOrderGridArchive extends OptionalTable
{
    protected string $tableName = 'magento_sales_order_grid_archive';
    protected string $orderIdField = 'entity_id';
}
