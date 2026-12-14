<?php

declare(strict_types=1);

namespace RunAsRoot\ProductPriorities\Model\ResourceModel\Report;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * Units sold per product from Magento's Bestsellers report, over the same period the Priority column uses.
 */
class SoldQuantity
{
    public const PRODUCT_ID = 'product_id';
    public const QTY = 'qty_ordered';

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * Builds a select with one row per product: its ID and the units sold since the given date.
     *
     * Without a date, the yearly aggregation covers all report data.
     *
     * @param string|null $fromDate
     * @return Select
     */
    public function getSelect(?string $fromDate): Select
    {
        $table = $fromDate
            ? 'sales_bestsellers_aggregated_daily'
            : 'sales_bestsellers_aggregated_yearly';

        $select = $this->resource->getConnection()->select()
            ->from(
                ['bestsellers' => $this->resource->getTableName($table)],
                [
                    self::PRODUCT_ID => 'bestsellers.product_id',
                    self::QTY => new \Zend_Db_Expr('SUM(bestsellers.qty_ordered)'),
                ]
            )
            ->where('bestsellers.product_id IS NOT NULL')
            ->group('bestsellers.product_id');

        if ($fromDate) {
            $select->where('bestsellers.period >= ?', $fromDate);
        }

        return $select;
    }
}
