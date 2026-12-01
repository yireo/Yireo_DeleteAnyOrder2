<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Fixer\DataProvider;

use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Fixer\AbstractTable;
use Yireo\DeleteAnyOrder2\Fixer\DataProvider\Table;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesCreditmemoGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesInvoiceGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesOrderGridArchive;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesShipmentGridArchive;

class TableTest extends TestCase
{
    public function testAllTableClassesAreTables(): void
    {
        $tableClasses = (new Table())->getTableClasses();

        $this->assertNotEmpty($tableClasses);
        $this->assertSame(array_unique($tableClasses), $tableClasses);
        foreach ($tableClasses as $tableClass) {
            $this->assertTrue(is_subclass_of($tableClass, AbstractTable::class), $tableClass);
        }
    }

    public function testIncludesSalesArchiveGridTables(): void
    {
        $tableClasses = (new Table())->getTableClasses();

        $this->assertContains(SalesOrderGridArchive::class, $tableClasses);
        $this->assertContains(SalesInvoiceGridArchive::class, $tableClasses);
        $this->assertContains(SalesShipmentGridArchive::class, $tableClasses);
        $this->assertContains(SalesCreditmemoGridArchive::class, $tableClasses);
    }
}
