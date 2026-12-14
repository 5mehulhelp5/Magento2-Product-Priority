<?php

declare(strict_types=1);

namespace RunAsRoot\ProductPriorities\Test\Unit\Model;

use PHPUnit\Framework\Attributes\DataProvider as DataProviderAttribute;
use PHPUnit\Framework\TestCase;
use RunAsRoot\ProductPriorities\Model\ContrastColor;

class ContrastColorTest extends TestCase
{
    /**
     * @dataProvider colors
     */
    #[DataProviderAttribute('colors')]
    public function testForBackground(?string $background, string $expected): void
    {
        self::assertSame($expected, (new ContrastColor())->forBackground($background));
    }

    public static function colors(): array
    {
        return [
            'default A green' => ['rgb(0,128,0)', ContrastColor::LIGHT],
            'default B green' => ['rgb(9,211,56)', ContrastColor::DARK],
            'default F red' => ['rgb(255,0,0)', ContrastColor::DARK],
            'color picker spacing' => ['rgb(9, 211, 56)', ContrastColor::DARK],
            'space separated' => ['rgb(0 0 128)', ContrastColor::LIGHT],
            'rgba' => ['rgba(16, 15, 15, 0.9)', ContrastColor::LIGHT],
            'long hex' => ['#154BA6', ContrastColor::LIGHT],
            'short hex' => ['#ff0', ContrastColor::DARK],
            'white' => ['#FFFFFF', ContrastColor::DARK],
            'named color' => ['navy', ContrastColor::DARK],
            'transparent' => ['transparent', ContrastColor::DARK],
            'empty' => [null, ContrastColor::DARK],
        ];
    }
}
