<?php

declare(strict_types=1);

namespace RunAsRoot\ProductPriorities\Test\Unit\Ui\Component\Listing\Columns;

use PHPUnit\Framework\Attributes\DataProvider as DataProviderAttribute;
use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use Magento\Framework\DB\Select;
use Magento\Framework\DB\Select\SelectRenderer;
use Magento\Ui\DataProvider\AbstractDataProvider;
use PHPUnit\Framework\TestCase;
use Magento\Framework\View\Element\UiComponent\Processor;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use RunAsRoot\ProductPriorities\ConfigProvider\General as ConfigProvider;
use RunAsRoot\ProductPriorities\DataProvider\Priority as DataProvider;
use RunAsRoot\ProductPriorities\Model\ContrastColor;
use RunAsRoot\ProductPriorities\Model\ResourceModel\Report\SoldQuantity;
use RunAsRoot\ProductPriorities\Ui\Component\Listing\Columns\ProductPriority;

class ProductPriorityTest extends TestCase
{
    private ConfigProvider $configProvider;

    private DataProvider $dataProvider;

    private Processor $processorMock;

    private ContextInterface $contextMock;

    private ProductPriority $sut;

    private SoldQuantity $soldQuantity;

    protected function setUp(): void
    {
        $this->contextMock = $this->createMock(ContextInterface::class);
        $uiComponentFactory = $this->createMock(UiComponentFactory::class);
        $this->configProvider = $this->createMock(ConfigProvider::class);
        $this->dataProvider = $this->createMock(DataProvider::class);

        $this->sut = new ProductPriority(
            $this->contextMock,
            $uiComponentFactory,
            $this->configProvider,
            $this->dataProvider,
            new ContrastColor(),
            $this->soldQuantity = $this->createMock(SoldQuantity::class)
        );
        $this->sut->setData('name', ProductPriority::FIELD_NAME);
    }

    public function testPrepareModuleEnabled(): void
    {
        $this->prepareSetUp();
        $this->configProvider->method('isModuleEnabled')
            ->willReturn(true);

        $this->sut->prepare();
        $config = $this->sut->getDataByKey('config');

        self::assertEmpty($config);
    }

    public function testPrepareModuleDisabled(): void
    {
        $this->prepareSetUp();

        $this->configProvider->method('isModuleEnabled')
            ->willReturn(false);

        $this->sut->prepare();
        $config = $this->sut->getDataByKey('config');

        self::assertNotEmpty($config);
        self::assertArrayHasKey('componentDisabled', $config);
        self::assertTrue($config['componentDisabled']);
    }

    private function prepareSetUp(): void
    {
        $this->processorMock = $this->createMock(Processor::class);

        $this->contextMock->expects($this->atLeastOnce())
            ->method('getProcessor')
            ->willReturn($this->processorMock);

        $this->processorMock->expects($this->atLeastOnce())
            ->method('register');
    }

    /**
     * @dataProvider prepareDataSourceDataProvider
     */
    #[DataProviderAttribute('prepareDataSourceDataProvider')]
    public function testPrepareDataSourceIsModuleDisabled($dataSource, $expectedResult): void
    {
        $this->configProvider->method('isModuleEnabled')->willReturn(false);
        self::assertNotEquals($expectedResult, $this->sut->prepareDataSource($dataSource));
    }

    /**
     * @dataProvider prepareDataSourceDataProvider
     */
    #[DataProviderAttribute('prepareDataSourceDataProvider')]
    public function testPrepareDataSourceIsModuleEnabled($dataSource, $expectedResult): void
    {
        $this->configProvider->method('isModuleEnabled')->willReturn(true);
        $this->dataProvider->method('getData')->willReturn([2 => [
            'name' => 'A',
            'cell_color' => 'rgb(0,128,0)'
        ]]);
        self::assertEquals($expectedResult, $this->sut->prepareDataSource($dataSource));
    }

    /**
     * @dataProvider sortingDirections
     */
    #[DataProviderAttribute('sortingDirections')]
    public function testSortsByUnitsSold(string $direction, string $expectedOrder): void
    {
        $this->prepareSetUp();
        $this->configProvider->method('isModuleEnabled')->willReturn(true);
        $this->configProvider->method('getFromDate')->willReturn('2026-11-14');

        $adapter = $this->createMock(Mysql::class);
        $renderer = $this->createMock(SelectRenderer::class);
        $select = new Select($adapter, $renderer);
        $select->from(['e' => 'catalog_product_entity']);
        $soldSelect = new Select($adapter, $renderer);

        $this->soldQuantity->expects(self::once())
            ->method('getSelect')
            ->with('2026-11-14')
            ->willReturn($soldSelect);
        $collection = $this->createMock(ProductCollection::class);
        $collection->method('getSelect')->willReturn($select);
        $dataProvider = $this->createMock(AbstractDataProvider::class);
        $dataProvider->method('getCollection')->willReturn($collection);

        $this->contextMock->method('getDataProvider')->willReturn($dataProvider);
        $this->contextMock->method('getRequestParam')
            ->with('sorting')
            ->willReturn(['field' => ProductPriority::FIELD_NAME, 'direction' => $direction]);

        $this->sut->prepare();

        $join = $select->getPart(Select::FROM)['run_as_root_priority'];
        self::assertSame(Select::LEFT_JOIN, $join['joinType']);
        self::assertSame($soldSelect, $join['tableName']);
        $order = $select->getPart(Select::ORDER);
        self::assertSame('COALESCE(run_as_root_priority.qty_ordered, 0) ' . $expectedOrder, (string)$order[0]);
        self::assertSame(['e.entity_id', Select::SQL_ASC], $order[1]);
    }

    public static function sortingDirections(): array
    {
        return [
            'grade A first' => ['asc', Select::SQL_DESC],
            'grade F first' => ['desc', Select::SQL_ASC],
        ];
    }

    public function testIgnoresSortingByOtherColumns(): void
    {
        $this->prepareSetUp();
        $this->configProvider->method('isModuleEnabled')->willReturn(true);
        $this->contextMock->method('getRequestParam')
            ->with('sorting')
            ->willReturn(['field' => 'sku', 'direction' => 'asc']);

        $this->soldQuantity->expects(self::never())->method('getSelect');
        $this->contextMock->expects(self::never())->method('getDataProvider');

        $this->sut->prepare();
    }

    public static function prepareDataSourceDataProvider(): array
    {
        return [
            'excludedPriority' => [
                'dataSource' => [
                    'data' => [
                        'items' => [
                            [
                                'entity_id' => 1,
                            ]
                        ]
                    ]
                ],
                'expectedResult' => [
                    'data' => [
                        'items' => [
                            [
                                'entity_id' => 1,
                                ProductPriority::FIELD_NAME => ProductPriority::DEFAULT_VALUE + [
                                    ProductPriority::TEXT_COLOR_KEY => ContrastColor::DARK
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            'includedPriority' => [
                'dataSource' => [
                    'data' => [
                        'items' => [
                            [
                                'entity_id' => 2
                            ]
                        ]
                    ]
                ],
                'expectedResult' => [
                    'data' => [
                        'items' => [
                            [
                                'entity_id' => 2,
                                ProductPriority::FIELD_NAME => [
                                    'name' => 'A',
                                    'cell_color' => 'rgb(0,128,0)',
                                    ProductPriority::TEXT_COLOR_KEY => ContrastColor::LIGHT
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];
    }
}
