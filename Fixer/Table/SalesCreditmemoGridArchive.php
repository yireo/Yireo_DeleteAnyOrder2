<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Fixer\Table;

use Yireo\DeleteAnyOrder2\Fixer\OptionalTable;

class SalesCreditmemoGridArchive extends OptionalTable
{
    protected string $tableName = 'magento_sales_creditmemo_grid_archive';
    protected string $orderIdField = 'order_id';
}
