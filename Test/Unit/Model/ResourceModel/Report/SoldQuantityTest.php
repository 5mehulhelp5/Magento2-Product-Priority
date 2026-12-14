<?php

declare(strict_types=1);

namespace RunAsRoot\ProductPriorities\Test\Unit\Model\ResourceModel\Report;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use Magento\Framework\DB\Select;
use Magento\Framework\DB\Select\SelectRenderer;
use PHPUnit\Framework\TestCase;
use RunAsRoot\ProductPriorities\Model\ResourceModel\Report\SoldQuantity;

class SoldQuantityTest extends TestCase
{
    /** @var SoldQuantity */
    private SoldQuantity $sut;

    protected function setUp(): void
    {
        $connection = $this->createMock(Mysql::class);
        $connection->method('select')
            ->willReturnCallback(fn () => new Select($connection, $this->createMock(SelectRenderer::class)));
        $connection->method('quoteInto')
            ->willReturnCallback(fn (string $text, $value) => str_replace('?', "'" . $value . "'", $text));

        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->willReturnArgument(0);

        $this->sut = new SoldQuantity($resource);
    }

    public function testUsesDailyReportFromDate(): void
    {
        $select = $this->sut->getSelect('2026-11-14');

        $from = $select->getPart(Select::FROM);
        self::assertSame('sales_bestsellers_aggregated_daily', $from['bestsellers']['tableName']);
        self::assertContains("AND (bestsellers.period >= '2026-11-14')", $select->getPart(Select::WHERE));
        self::assertSame(['bestsellers.product_id'], $select->getPart(Select::GROUP));
    }

    public function testUsesYearlyReportWithoutDate(): void
    {
        $select = $this->sut->getSelect(null);

        $from = $select->getPart(Select::FROM);
        self::assertSame('sales_bestsellers_aggregated_yearly', $from['bestsellers']['tableName']);
        self::assertSame(['(bestsellers.product_id IS NOT NULL)'], $select->getPart(Select::WHERE));
    }
}
