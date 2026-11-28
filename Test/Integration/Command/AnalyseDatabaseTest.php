<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Integration\Command;

use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\DeleteAnyOrder2\Command\AnalyseDatabase;
use Yireo\DeleteAnyOrder2\Fixer\Fixer;
use Yireo\DeleteAnyOrder2\Test\Integration\OrphanFixture;

/**
 * @magentoDbIsolation enabled
 * @magentoAppArea adminhtml
 */
class AnalyseDatabaseTest extends TestCase
{
    use OrphanFixture;

    protected function setUp(): void
    {
        $this->resetFixer();
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testReportsOrphansPerTable(): void
    {
        $this->addOrphan();

        $objectManager = Bootstrap::getObjectManager();
        $commandTester = new CommandTester($objectManager->create(AnalyseDatabase::class));
        $result = $commandTester->execute([]);
        $display = $commandTester->getDisplay();

        $this->assertSame(Command::SUCCESS, $result);
        foreach ($objectManager->create(Fixer::class)->getTables() as $table) {
            $this->assertStringContainsString(' order orphans in ' . $table->getTableName(), $display);
        }

        $this->assertMatchesRegularExpression('/Found [1-9][0-9]* order orphans in \S*sales_order_grid\n/', $display);
        $this->assertTrue($this->orphanExists());
    }
}
