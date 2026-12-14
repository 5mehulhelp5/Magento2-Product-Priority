<?php

declare(strict_types=1);

namespace RunAsRoot\ProductPriorities\Ui\Component\Listing\Columns;

use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\DB\Select;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Magento\Ui\DataProvider\AbstractDataProvider;
use RunAsRoot\ProductPriorities\ConfigProvider\General as ConfigProvider;
use RunAsRoot\ProductPriorities\DataProvider\Priority as DataProvider;
use RunAsRoot\ProductPriorities\Model\ContrastColor;
use RunAsRoot\ProductPriorities\Model\ResourceModel\Report\SoldQuantity;

class ProductPriority extends Column
{
    public const FIELD_NAME = 'product_priority';

    public const DEFAULT_VALUE = [
        'name' => '-',
        'cell_color' => 'transparent'
    ];

    public const TEXT_COLOR_KEY = 'text_color';

    private const SORT_ALIAS = 'run_as_root_priority';

    private ConfigProvider $configProvider;

    private DataProvider $dataProvider;

    private ContrastColor $contrastColor;

    private SoldQuantity $soldQuantity;

    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        ConfigProvider $configProvider,
        DataProvider $dataProvider,
        ContrastColor $contrastColor,
        SoldQuantity $soldQuantity,
        array $components = [],
        array $data = []
    )
    {
        parent::__construct($context, $uiComponentFactory, $components, $data);

        $this->configProvider = $configProvider;
        $this->dataProvider = $dataProvider;
        $this->contrastColor = $contrastColor;
        $this->soldQuantity = $soldQuantity;
    }

    public function prepareDataSource(array $dataSource): array
    {
        $dataSource = parent::prepareDataSource($dataSource);

        if (empty($dataSource['data']['items']) || !$this->configProvider->isModuleEnabled()) {
            return $dataSource;
        }

        $data = $this->dataProvider->getData();

        foreach ($dataSource['data']['items'] as &$item) {
            $priority = $data[$item['entity_id']] ?? self::DEFAULT_VALUE;
            $priority[self::TEXT_COLOR_KEY] = $this->contrastColor->forBackground($priority['cell_color'] ?? null);
            $item[self::FIELD_NAME] = $priority;
        }

        return $dataSource;
    }

    public function prepare()
    {
        parent::prepare();

        if (!$this->configProvider->isModuleEnabled()) {
            $config = $this->getData('config');
            $config['componentDisabled'] = true;
            $this->setData('config', $config);
        }
    }

    /**
     * Sorts by units sold in the priority period, because the priority is not a product attribute.
     *
     * Ascending order lists grade A first. Products without sales come last.
     *
     * @return void
     */
    protected function applySorting()
    {
        $sorting = $this->getContext()->getRequestParam('sorting');
        $direction = strtoupper((string)($sorting['direction'] ?? ''));

        if (($sorting['field'] ?? null) !== $this->getName()
            || !in_array($direction, [Select::SQL_ASC, Select::SQL_DESC], true)
            || $this->getData('config/sortable') === false
            || !$this->configProvider->isModuleEnabled()
        ) {
            return;
        }

        $dataProvider = $this->getContext()->getDataProvider();
        $collection = $dataProvider instanceof AbstractDataProvider ? $dataProvider->getCollection() : null;
        if (!$collection instanceof AbstractDb) {
            return;
        }

        $select = $collection->getSelect();
        if (!array_key_exists(self::SORT_ALIAS, $select->getPart(Select::FROM))) {
            $select->joinLeft(
                [self::SORT_ALIAS => $this->soldQuantity->getSelect($this->configProvider->getFromDate())],
                self::SORT_ALIAS . '.' . SoldQuantity::PRODUCT_ID . ' = e.entity_id',
                []
            );
        }

        $select->order(new \Zend_Db_Expr(
            'COALESCE(' . self::SORT_ALIAS . '.' . SoldQuantity::QTY . ', 0) '
            . ($direction === Select::SQL_ASC ? Select::SQL_DESC : Select::SQL_ASC)
        ));
        $select->order('e.entity_id ' . Select::SQL_ASC);
    }
}
