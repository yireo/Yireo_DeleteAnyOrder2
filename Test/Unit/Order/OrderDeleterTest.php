<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Order;

use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Logger\AuditLogger;
use Yireo\DeleteAnyOrder2\Order\OrderDeleter;

class OrderDeleterTest extends TestCase
{
    public function testInvalidOrderIdThrowsWithoutTouchingRepository(): void
    {
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->expects($this->never())->method('get');
        $orderRepository->expects($this->never())->method('delete');

        $auditLogger = $this->createMock(AuditLogger::class);
        $auditLogger->expects($this->never())->method('log');

        $this->expectException(NoSuchEntityException::class);
        (new OrderDeleter($orderRepository, $auditLogger))->delete(0);
    }

    public function testDeletesOrderAndLogsIt(): void
    {
        $order = $this->createMock(OrderInterface::class);
        $order->method('getIncrementId')->willReturn('100000042');

        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->expects($this->once())->method('get')->with(42)->willReturn($order);
        $orderRepository->expects($this->once())->method('delete')->with($order)->willReturn(true);

        $auditLogger = $this->createMock(AuditLogger::class);
        $auditLogger->expects($this->once())->method('log')->with(
            'Deleted order',
            ['order_id' => 42, 'increment_id' => '100000042'],
            AuditLogger::ACTOR_CLI
        );

        (new OrderDeleter($orderRepository, $auditLogger))->delete(42, AuditLogger::ACTOR_CLI);
    }

    public function testFailedDeletionIsNotLogged(): void
    {
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('get')->willReturn($this->createMock(OrderInterface::class));
        $orderRepository->method('delete')->willThrowException(new CouldNotDeleteException(new Phrase('Failed')));

        $auditLogger = $this->createMock(AuditLogger::class);
        $auditLogger->expects($this->never())->method('log');

        $this->expectException(CouldNotDeleteException::class);
        (new OrderDeleter($orderRepository, $auditLogger))->delete(42);
    }
}
