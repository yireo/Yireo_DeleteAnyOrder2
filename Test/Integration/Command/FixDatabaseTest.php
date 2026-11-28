<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Integration\Command;

use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\DeleteAnyOrder2\Command\FixDatabase;
use Yireo\DeleteAnyOrder2\Test\Integration\OrphanFixture;

/**
 * @magentoDbIsolation enabled
 * @magentoAppArea adminhtml
 */
class FixDatabaseTest extends TestCase
{
    use OrphanFixture;

    protected function setUp(): void
    {
        $this->resetFixer();
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testDryRunKeepsOrphans(): void
    {
        $this->addOrphan();

        $commandTester = $this->createCommandTester();
        $result = $commandTester->execute(['--dry-run' => true]);

        $this->assertSame(Command::SUCCESS, $result);
        $this->assertMatchesRegularExpression('/Found [1-9][0-9]* order orphans in \S*sales_order_grid/', $commandTester->getDisplay());
        $this->assertTrue($this->orphanExists());
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testForceRemovesOrphans(): void
    {
        $this->addOrphan();

        $commandTester = $this->createCommandTester();
        $result = $commandTester->execute(['--force' => true]);

        $this->assertSame(Command::SUCCESS, $result);
        $this->assertStringContainsString('Removed all orders orphans in', $commandTester->getDisplay());
        $this->assertFalse($this->orphanExists());
    }

    public function testWithoutOrdersReportsNothingToCleanUp(): void
    {
        $this->deleteAllOrders();
        $this->addOrphan();

        $commandTester = $this->createCommandTester();
        $result = $commandTester->execute(['--force' => true]);

        $this->assertSame(Command::SUCCESS, $result);
        $this->assertStringContainsString('No orders to clean up', $commandTester->getDisplay());
        $this->assertTrue($this->orphanExists());
    }

    private function createCommandTester(): CommandTester
    {
        return new CommandTester(Bootstrap::getObjectManager()->create(FixDatabase::class));
    }
}
