<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Fixer\Table;

use Yireo\DeleteAnyOrder2\Fixer\OptionalTable;

class SalesShipmentGridArchive extends OptionalTable
{
    protected string $tableName = 'magento_sales_shipment_grid_archive';
    protected string $orderIdField = 'order_id';
}
