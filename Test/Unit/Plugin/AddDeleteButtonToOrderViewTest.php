<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Plugin;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Escaper;
use Magento\Sales\Block\Adminhtml\Order\View as OrderView;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Plugin\AddDeleteButtonToOrderView;

class AddDeleteButtonToOrderViewTest extends TestCase
{
    public function testNoButtonWithoutOrder(): void
    {
        $orderView = $this->createMock(OrderView::class);
        $orderView->method('getOrderId')->willReturn(null);
        $orderView->expects($this->never())->method('addButton');

        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturn(true);

        $this->createPlugin($authorization)->beforeSetLayout($orderView);
    }

    public function testNoButtonWithoutPermission(): void
    {
        $orderView = $this->createMock(OrderView::class);
        $orderView->method('getOrderId')->willReturn('42');
        $orderView->expects($this->never())->method('addButton');

        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->expects($this->once())->method('isAllowed')
            ->with('Yireo_DeleteAnyOrder2::delete_order')
            ->willReturn(false);

        $this->createPlugin($authorization)->beforeSetLayout($orderView);
    }

    public function testAddsDeleteButtonWithEscapedConfirmation(): void
    {
        $orderView = $this->createMock(OrderView::class);
        $orderView->method('getOrderId')->willReturn('42');
        $orderView->expects($this->once())->method('getUrl')
            ->with('deleteanyorder/order/delete', ['order_id' => 42])
            ->willReturn('https://example.com/admin/deleteanyorder/order/delete/order_id/42/');

        $button = [];
        $orderView->expects($this->once())->method('addButton')
            ->willReturnCallback(function (string $buttonId, array $data) use (&$button, $orderView) {
                $this->assertSame('deleteanyorder', $buttonId);
                $button = $data;
                return $orderView;
            });

        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturn(true);

        $this->createPlugin($authorization)->beforeSetLayout($orderView);

        $this->assertSame('Delete', (string)$button['label']);
        $this->assertSame('delete', $button['class']);
        $this->assertSame(
            "deleteConfirm('[Are you sure you want to delete this order permanently?]', "
            . "'[https://example.com/admin/deleteanyorder/order/delete/order_id/42/]', {data: {}})",
            $button['onclick']
        );
    }

    private function createPlugin(AuthorizationInterface $authorization): AddDeleteButtonToOrderView
    {
        $escaper = $this->createMock(Escaper::class);
        $escaper->method('escapeJs')->willReturnCallback(fn (string $value) => '[' . $value . ']');

        return new AddDeleteButtonToOrderView($authorization, $escaper);
    }
}
