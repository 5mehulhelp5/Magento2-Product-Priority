<?php

declare(strict_types=1);

namespace RunAsRoot\ProductPriorities\Test\Unit\Ui\Component\Listing\Columns;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use PHPUnit\Framework\TestCase;
use RunAsRoot\ProductPriorities\Model\ContrastColor;
use RunAsRoot\ProductPriorities\Ui\Component\Listing\Columns\CellColor;

class CellColorTest extends TestCase
{
    public function testAddsReadableTextColor(): void
    {
        $sut = new CellColor(
            $this->createMock(ContextInterface::class),
            $this->createMock(UiComponentFactory::class),
            new ContrastColor(),
            [],
            ['name' => 'cell_color']
        );

        $result = $sut->prepareDataSource(['data' => ['items' => [
            ['cell_color' => 'rgb(0,128,0)'],
            ['cell_color' => 'rgb(255,248,115)'],
        ]]]);

        self::assertSame(ContrastColor::LIGHT, $result['data']['items'][0]['cell_color_text_color']);
        self::assertSame(ContrastColor::DARK, $result['data']['items'][1]['cell_color_text_color']);
    }
}
