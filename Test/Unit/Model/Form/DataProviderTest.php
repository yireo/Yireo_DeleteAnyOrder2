<?php
declare(strict_types=1);

namespace Yireo\DeleteAnyOrder2\Test\Unit\Model\Form;

use Magento\Framework\Api\Filter;
use PHPUnit\Framework\TestCase;
use Yireo\DeleteAnyOrder2\Model\Form\DataProvider;

class DataProviderTest extends TestCase
{
    public function testProvidesNoData(): void
    {
        $dataProvider = new DataProvider('deleteanyorder_form_data_source', 'form_id', 'form_id');

        $this->assertSame([], $dataProvider->getData());
        $this->assertNull($dataProvider->addFilter($this->createMock(Filter::class)));
    }
}
