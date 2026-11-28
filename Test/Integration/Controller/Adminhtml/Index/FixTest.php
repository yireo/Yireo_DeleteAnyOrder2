<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Integration\Controller\Adminhtml\Index;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Yireo\DeleteAnyOrder2\Test\Integration\OrphanFixture;

/**
 * @magentoAppArea adminhtml
 */
class FixTest extends AbstractBackendController
{
    use OrphanFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetFixer();
        $this->resource = 'Yireo_DeleteAnyOrder2::fix';
        $this->uri = 'backend/deleteanyorder/index/fix';
        $this->httpMethod = HttpRequest::METHOD_POST;
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     * @magentoDbIsolation enabled
     */
    public function testGetRequestDoesNotFixDatabase(): void
    {
        $this->addOrphan();

        $this->getRequest()->setMethod(HttpRequest::METHOD_GET);
        $this->dispatch($this->uri);

        $this->assertSame(404, $this->getResponse()->getHttpResponseCode());
        $this->assertTrue($this->orphanExists());
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     * @magentoDbIsolation enabled
     */
    public function testPostRequestFixesDatabase(): void
    {
        $this->addOrphan();

        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->dispatch($this->uri);

        $this->assertRedirect($this->stringContains('deleteanyorder/index/index'));
        $this->assertFalse($this->orphanExists());
        $this->assertSessionMessages($this->containsEqual('Fixed the database'), MessageInterface::TYPE_NOTICE);
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testPostRequestWithoutOrdersReportsNothingToCleanUp(): void
    {
        $this->deleteAllOrders();
        $this->addOrphan();

        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->dispatch($this->uri);

        $this->assertRedirect($this->stringContains('deleteanyorder/index/index'));
        $this->assertTrue($this->orphanExists());
        $this->assertSessionMessages($this->equalTo(['No orders to clean up']), MessageInterface::TYPE_NOTICE);
    }
}
