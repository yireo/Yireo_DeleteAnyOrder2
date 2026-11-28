<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Integration\Block\Adminhtml;

use Magento\Framework\Exception\AuthenticationException;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Magento\TestFramework\Request;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\View\Result\Page as ResultPage;
use Magento\Backend\App\Action\Context as ActionContext;
use Yireo\DeleteAnyOrder2\Controller\Adminhtml\Index\Index;
use Yireo\DeleteAnyOrder2\Fixer\Fixer;
use Yireo\DeleteAnyOrder2\Fixer\Table\SalesOrderGrid;
use Yireo\DeleteAnyOrder2\Test\Integration\OrphanFixture;

/**
 *
 */
class OverviewTest extends AbstractBackendController
{
    use OrphanFixture;

    /**
     * Setup method
     * @throws AuthenticationException
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Yireo_DeleteAnyOrder2::index';
        $this->uri = 'backend/deleteanyorder/index/index';
    }

    /**
     *
     */
    public function testReturnsResultInstance()
    {
        $context = Bootstrap::getObjectManager()->create(ActionContext::class);
        $resultPageFactory = new PageFactory(Bootstrap::getObjectManager());
        $controller = new Index($context, $resultPageFactory);
        $result = $controller->execute();
        $this->assertInstanceOf(ResultPage::class, $result);
    }

    /**
     *
     */
    public function testCanHandleGetRequests()
    {
        $this->getRequest()->setMethod(Request::METHOD_GET);
        $this->dispatch($this->uri);
        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
    }

    /**
     * Test whether the page contains valid body content
     */
    public function testValidBodyContent()
    {
        $this->dispatch($this->uri);
        $body = $this->getResponse()->getBody();
        $this->assertTrue((bool)strpos($body, 'Delete Any Order'));

    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     * @magentoDbIsolation enabled
     */
    public function testOverviewShowsTablesWithOrphansAndFixButton()
    {
        $this->resetFixer();
        $this->addOrphan();

        $this->dispatch($this->uri);
        $body = (string)$this->getResponse()->getBody();

        $fixer = Bootstrap::getObjectManager()->get(Fixer::class);
        foreach ($fixer->getTables() as $table) {
            $this->assertStringContainsString('<td>' . $table->getTableName() . '</td>', $body);
        }

        $gridTable = preg_quote(Bootstrap::getObjectManager()->get(SalesOrderGrid::class)->getTableName(), '/');
        $this->assertMatchesRegularExpression(
            '/<td>' . $gridTable . '<\/td>\s*<td>[1-9][0-9]*<\/td>\s*<td>[1-9][0-9]*<\/td>/',
            $body
        );
        $this->assertStringContainsString('Fix Database', $body);
    }
}
