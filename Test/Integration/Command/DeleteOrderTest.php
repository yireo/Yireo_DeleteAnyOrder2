<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Integration\Command;

use Magento\Framework\Registry;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\DeleteAnyOrder2\Command\DeleteOrder;
use Yireo\DeleteAnyOrder2\Test\Integration\OrderTestTrait;

/**
 * @magentoDbIsolation enabled
 * @magentoAppArea adminhtml
 */
class DeleteOrderTest extends TestCase
{
    use OrderTestTrait;

    protected function tearDown(): void
    {
        Bootstrap::getObjectManager()->get(Registry::class)->unregister('isSecureArea');
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testDeletesOrder(): void
    {
        $orderId = $this->getOrderId();

        $commandTester = $this->createCommandTester();
        $result = $commandTester->execute(['order_id' => (string)$orderId, '--force' => true]);

        $this->assertSame(Command::SUCCESS, $result, $commandTester->getDisplay());
        $this->assertStringContainsString('Removed order successfully', $commandTester->getDisplay());
        $this->assertFalse($this->orderExists($orderId));
    }

    public function testUnknownOrderFails(): void
    {
        $commandTester = $this->createCommandTester();
        $result = $commandTester->execute(['order_id' => '987654321', '--force' => true]);

        $this->assertSame(Command::FAILURE, $result);
        $this->assertStringContainsString('Unable to delete order', $commandTester->getDisplay());
    }

    private function createCommandTester(): CommandTester
    {
        return new CommandTester(Bootstrap::getObjectManager()->create(DeleteOrder::class));
    }
}
