<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Controller\Adminhtml\Order;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Backend\Model\View\Result\RedirectFactory;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Framework\Phrase;
use Magento\Sales\Model\ResourceModel\Order\Collection;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Magento\Ui\Component\MassAction\Filter;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\DeleteAnyOrder2\Controller\Adminhtml\Order\MassDelete;
use Yireo\DeleteAnyOrder2\Order\OrderDeleter;

class MassDeleteTest extends TestCase
{
    public function testFailedOrdersAreLoggedAndOtherOrdersAreDeleted(): void
    {
        $exception = new CouldNotDeleteException(new Phrase('Database is locked'));

        $deletedOrderIds = [];
        $orderDeleter = $this->createMock(OrderDeleter::class);
        $orderDeleter->expects($this->exactly(2))->method('delete')
            ->willReturnCallback(function (int $orderId) use (&$deletedOrderIds, $exception) {
                if ($orderId === 2) {
                    throw $exception;
                }

                $deletedOrderIds[] = $orderId;
            });

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error')
            ->with('Unable to remove order 2: Database is locked', ['exception' => $exception]);

        $notices = [];
        $errors = [];
        $messageManager = $this->createMock(MessageManager::class);
        $messageManager->method('addNoticeMessage')->willReturnCallback(function ($message) use (&$notices) {
            $notices[] = (string)$message;
        });
        $messageManager->method('addErrorMessage')->willReturnCallback(function ($message) use (&$errors) {
            $errors[] = (string)$message;
        });

        $redirect = $this->createMock(Redirect::class);
        $redirect->expects($this->once())->method('setPath')->with('sales/order/index')->willReturnSelf();

        $result = $this->createController($orderDeleter, $logger, $messageManager, $redirect, ['1', '2'])->execute();

        $this->assertSame($redirect, $result);
        $this->assertSame([1], $deletedOrderIds);
        $this->assertSame(['Removed 1 orders'], $notices);
        $this->assertSame(['Unable to remove 1 orders'], $errors);
    }

    private function createController(
        OrderDeleter $orderDeleter,
        LoggerInterface $logger,
        MessageManager $messageManager,
        Redirect $redirect,
        array $orderIds
    ): MassDelete {
        $redirectFactory = $this->createMock(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);

        $context = $this->createMock(Context::class);
        $context->method('getMessageManager')->willReturn($messageManager);
        $context->method('getResultRedirectFactory')->willReturn($redirectFactory);

        $collection = $this->createMock(Collection::class);
        $collection->method('getAllIds')->willReturn($orderIds);

        $filter = $this->createMock(Filter::class);
        $filter->method('getCollection')->willReturn($collection);

        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);

        return new MassDelete($context, $filter, $collectionFactory, $orderDeleter, $logger);
    }
}
