<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Fixer;

use Magento\Framework\ObjectManagerInterface;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesOrderGrid;
use Yireo\DeleteAnyOrder2\Fixer\TableFactory;

class TableFactoryTest extends TestCase
{
    public function testCreatesSharedTableInstance(): void
    {
        $table = $this->createMock(SalesOrderGrid::class);

        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->expects($this->once())->method('get')->with(SalesOrderGrid::class)->willReturn($table);

        $this->assertSame($table, (new TableFactory($objectManager))->create(SalesOrderGrid::class));
    }
}
