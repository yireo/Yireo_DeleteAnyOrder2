<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Ui\Component\MassAction;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponent\Processor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Ui\Component\MassAction\DeleteOrderAction;

class DeleteOrderActionTest extends TestCase
{
    public static function getPermissions(): array
    {
        return [
            'allowed' => [true, false],
            'denied' => [false, true],
        ];
    }

    #[DataProvider('getPermissions')]
    public function testActionIsDisabledWithoutPermission(bool $isAllowed, bool $expectedDisabled): void
    {
        $context = $this->createMock(ContextInterface::class);
        $context->method('getProcessor')->willReturn($this->createMock(Processor::class));

        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->expects($this->once())->method('isAllowed')
            ->with('Yireo_DeleteAnyOrder2::delete_order')
            ->willReturn($isAllowed);

        $action = new DeleteOrderAction($context, $authorization, [], [
            'config' => ['type' => 'delete_any_order', 'url' => 'deleteanyorder/order/massDelete'],
        ]);
        $action->prepare();

        $config = $action->getConfiguration();
        $this->assertSame('delete_any_order', $config['type']);
        $this->assertSame($expectedDisabled, $config['actionDisable'] ?? false);
    }
}
