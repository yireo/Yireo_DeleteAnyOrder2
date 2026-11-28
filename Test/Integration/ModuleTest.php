<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Integration;

use Magento\Framework\Console\CommandListInterface;
use Magento\Framework\Event\ConfigInterface as EventConfig;
use Magento\Sales\Block\Adminhtml\Order\View as OrderView;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Command\AnalyseDatabase;
use Yireo\DeleteAnyOrder2\Command\DeleteOrder;
use Yireo\DeleteAnyOrder2\Command\FixDatabase;
use Yireo\DeleteAnyOrder2\Observer\Order\Delete\Cleanup;
use Yireo\DeleteAnyOrder2\Plugin\AddDeleteButtonToOrderView;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertInterceptorPluginIsRegistered;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;

class ModuleTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;
    use AssertInterceptorPluginIsRegistered;

    public function testModuleIsEnabled(): void
    {
        $this->assertModuleIsRegistered('Yireo_DeleteAnyOrder2');
        $this->assertModuleIsEnabled('Yireo_DeleteAnyOrder2');
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testOrderViewPluginIsRegistered(): void
    {
        $this->assertInterceptorPluginIsRegistered(
            OrderView::class,
            AddDeleteButtonToOrderView::class,
            'Yireo_DeleteAnyOrder2::addDeleteButton'
        );
    }

    public function testCleanupObserverIsRegistered(): void
    {
        $observers = Bootstrap::getObjectManager()->get(EventConfig::class)->getObservers('sales_order_delete_after');

        $this->assertArrayHasKey('yireo_deleteanyorder2_order_delete_cleanup', $observers);
        $this->assertSame(Cleanup::class, $observers['yireo_deleteanyorder2_order_delete_cleanup']['instance']);
    }

    public function testCommandsAreRegistered(): void
    {
        $commands = Bootstrap::getObjectManager()->get(CommandListInterface::class)->getCommands();

        $this->assertInstanceOf(DeleteOrder::class, $commands['yireo_deleteanyorder2_command_delete_order'] ?? null);
        $this->assertInstanceOf(
            AnalyseDatabase::class,
            $commands['yireo_deleteanyorder2_command_analyse_database'] ?? null
        );
        $this->assertInstanceOf(FixDatabase::class, $commands['yireo_deleteanyorder2_command_fix_database'] ?? null);
    }
}
