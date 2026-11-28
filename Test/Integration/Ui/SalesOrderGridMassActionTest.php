<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Integration\Ui;

use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class SalesOrderGridMassActionTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Magento_Sales::sales_order';
        $this->uri = 'backend/sales/order/index';
    }

    public function testOrderGridContainsDeleteMassAction(): void
    {
        $this->dispatch($this->uri);
        $body = (string)$this->getResponse()->getBody();

        $this->assertStringContainsString('"delete_any_order"', $body);
        $this->assertStringContainsString('deleteanyorder\/order\/massDelete', $body);
    }

    public function testOrderGridHidesDeleteMassActionWithoutPermission(): void
    {
        $acl = $this->_objectManager->get(AclBuilder::class)->getAcl();
        $acl->deny($this->_auth->getUser()->getRoles(), 'Yireo_DeleteAnyOrder2::delete_order');

        $this->dispatch($this->uri);
        $body = (string)$this->getResponse()->getBody();

        $this->assertStringContainsString('sales_order_grid', $body);
        $this->assertStringNotContainsString('"delete_any_order"', $body);
        $this->assertStringNotContainsString('deleteanyorder\/order\/massDelete', $body);
    }
}
