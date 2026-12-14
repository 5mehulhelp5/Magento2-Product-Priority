<?php

declare(strict_types=1);

namespace RunAsRoot\ProductPriorities\Ui\Component\Listing\Columns;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use RunAsRoot\ProductPriorities\Model\ContrastColor;

/**
 * Shows the cell color as a swatch with readable text in the Product Priorities grid.
 */
class CellColor extends Column
{
    public const TEXT_COLOR_SUFFIX = '_text_color';

    /** @var ContrastColor */
    private ContrastColor $contrastColor;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param ContrastColor $contrastColor
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        ContrastColor $contrastColor,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
        $this->contrastColor = $contrastColor;
    }

    /**
     * Adds the text color for each row's background color.
     *
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource): array
    {
        $dataSource = parent::prepareDataSource($dataSource);
        $field = (string)$this->getData('name');

        foreach ($dataSource['data']['items'] ?? [] as $key => $item) {
            $dataSource['data']['items'][$key][$field . self::TEXT_COLOR_SUFFIX] =
                $this->contrastColor->forBackground($item[$field] ?? null);
        }

        return $dataSource;
    }
}
