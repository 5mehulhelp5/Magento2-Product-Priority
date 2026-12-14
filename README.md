# Product Priority for Magento 2

<p>
  <picture>
    <source media="(prefers-reduced-motion: no-preference)" srcset="docs/images/product-priority-hero.svg">
    <img src="docs/images/product-priority-hero.png" alt="run_as_root Product Priority ranking products from A to F in the Magento product grid" width="1280">
  </picture>
</p>

[![Check Extension](https://github.com/run-as-root/Magento2-Product-Priority/actions/workflows/ci.yml/badge.svg)](https://github.com/run-as-root/Magento2-Product-Priority/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/run_as_root/ext-magento2-product-priorities?label=Packagist)](https://packagist.org/packages/run_as_root/ext-magento2-product-priorities)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

Product Priority adds a **Priority** column to the Magento Admin product grid. It ranks each product from **A** to **F** by units sold since a date you choose. Merchandisers can see at a glance which products drive sales and which need attention.

You can edit the grades, thresholds and cell colors in the Admin.

[Install](#installation) · [Configure](#configuration) · [How it works](#how-priorities-are-calculated) · [Screenshots](#screenshots) · [Contribute](#contributing)

## Requirements

- **Magento Open Source 2.4.7+** or a compatible **Mage-OS** release. [CI](.github/workflows/ci.yml) runs [Graycore’s Check Extension](https://github.com/graycoreio/github-actions-magento2) workflow against every currently supported Magento release.
- Magento’s **Bestsellers** report statistics. The module reads `sales_bestsellers_aggregated_daily`. Magento refreshes it nightly with the `aggregate_sales_report_bestsellers_data` cron job.

## Installation

```bash
composer require run_as_root/ext-magento2-product-priorities
bin/magento module:enable RunAsRoot_ProductPriorities
bin/magento setup:upgrade
```

In production, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy` during deployment.

## Configuration

Open **Stores → Configuration → run_as_root → Product Priorities** and configure the **Default Config** scope:

| Field | Path | Description |
|:--|:--|:--|
| Enable | `run_as_root_product_priority/general/enabled` | Shows the **Priority** column in **Catalog → Products**. |
| From Date | `run_as_root_product_priority/general/from_date` | Includes sales from this date onwards. Leave it empty to include all bestseller data. |

The module reads both values from the default scope. Website and store view values have no effect.

### Priority matrix

Manage the grades under **Marketing → run_as_root → Product Priorities**. The ACL resource `RunAsRoot_ProductPriorities::product_priorities` controls access. Each grade has a unique name, a unique threshold and a background color for its grid cell. Installation creates this default matrix:

| Grade | Share of the top seller’s units | Cell color |
|:--|:--|:--|
| A | 90% or more | `rgb(0,128,0)` |
| B | 75% or more | `rgb(9,211,56)` |
| C | 60% or more | `rgb(115,255,144)` |
| D | 45% or more | `rgb(255,248,115)` |
| E | 30% or more | `rgb(255,165,0)` |
| F | less than 30% | `rgb(255,0,0)` |

## How priorities are calculated

1. Magento’s Bestsellers report adds up `qty_ordered` for each product since **From Date**, across all store views.
2. The product with the most units sold is the top seller and gets 100%.
3. Each product’s share is `units sold × 100 ÷ top seller’s units`, rounded down to a whole percentage.
4. The product gets the grade with the highest threshold that its share reaches.

Products without sales in the period show `-`. Sort the grid by **Priority** to list grade A first. Sorting uses the same units sold, so products without sales come last. The grid uses the aggregated report, so orders appear after the next statistics refresh. To refresh it immediately, open **Reports → Statistics → Refresh Statistics** and refresh **Bestsellers**.

## Screenshots

<details open>
<summary>View the product grid, priority matrix and configuration</summary>

### Priority column in the product grid

![Magento product grid sorted by the Priority column, grading twelve products from A to F](docs/images/admin-product-grid.png)

### Priority matrix

![Product Priorities grid listing grades A to F with thresholds and cell colors](docs/images/admin-priority-matrix.png)

### Edit a grade

![Product Priority form with name, proportion value and a cell background color picker](docs/images/admin-priority-form.png)

### Configuration

![Product Priorities configuration with the Enable and From Date settings](docs/images/admin-configuration.png)

</details>

The screenshots show Magento Open Source 2.4.9 with synthetic demo products and orders.

## Extending

- `RunAsRoot\ProductPriorities\Api\ProductPriorityRepositoryInterface` saves, loads and deletes matrix entries (`save`, `get`, `delete`, `deleteById`).
- `RunAsRoot\ProductPriorities\Api\Data\ProductPriorityInterface` describes an entry: name, threshold (`proportion_value`) and `cell_color`.
- `RunAsRoot\ProductPriorities\DataProvider\Priority::getData()` returns the calculated grade for each product ID. The grid column `RunAsRoot\ProductPriorities\Ui\Component\Listing\Columns\ProductPriority` uses it.

Matrix entries are stored in the `run_as_root_product_priorities` table.

## Contributing

Issues and pull requests are welcome. Run the unit tests and the Magento coding standard locally before you open a pull request. CI runs both through Graycore’s Check Extension workflow.

## License

[MIT](LICENSE) © run_as_root GmbH
