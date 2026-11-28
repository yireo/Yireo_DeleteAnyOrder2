<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Block\Adminhtml\Form;

use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Block\Adminhtml\Form\FixButton;

class FixButtonTest extends TestCase
{
    public function testButtonSubmitsForm(): void
    {
        $buttonData = (new FixButton())->getButtonData();

        $this->assertSame('Fix Database', (string)$buttonData['label']);
        $this->assertSame('save primary', $buttonData['class']);
        $this->assertSame(['button' => ['event' => 'save']], $buttonData['data_attribute']['mage-init']);
    }
}
