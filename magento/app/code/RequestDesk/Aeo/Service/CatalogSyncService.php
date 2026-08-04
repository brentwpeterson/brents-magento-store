<?php
/**
 * RequestDesk AEO - Catalog Sync Service
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Service;

use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Framework\App\ResourceConnection;
use RequestDesk\Aeo\Model\ResourceModel\AeoData as AeoDataResource;

/**
 * Seeds and refreshes one requestdesk_aeo_data row per product, attaching a
 * lifetime revenue snapshot from sales_order_item. Score fields and status are
 * left untouched so a re-sync never wipes existing scores.
 */
class CatalogSyncService
{
    private const BATCH_SIZE = 500;

    /**
     * @param ProductCollectionFactory $productCollectionFactory
     * @param ResourceConnection $resource
     * @param AeoDataResource $aeoResource
     */
    public function __construct(
        private readonly ProductCollectionFactory $productCollectionFactory,
        private readonly ResourceConnection $resource,
        private readonly AeoDataResource $aeoResource
    ) {
    }

    /**
     * Sync every product into the AEO table with a fresh revenue snapshot.
     *
     * @return int Number of products processed
     */
    public function sync(): int
    {
        $revenueMap = $this->buildRevenueMap();

        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToSelect('name');
        $collection->setPageSize(self::BATCH_SIZE);
        $pages = $collection->getLastPageNumber();

        $processed = 0;
        for ($page = 1; $page <= $pages; $page++) {
            $collection->setCurPage($page);
            $collection->clear();

            $rows = [];
            foreach ($collection as $product) {
                $id = (int) $product->getId();
                $rows[] = [
                    'entity_id' => $id,
                    'sku' => (string) $product->getSku(),
                    'product_name' => (string) $product->getName(),
                    'revenue' => $revenueMap[$id]['revenue'] ?? 0,
                    'order_qty' => $revenueMap[$id]['qty'] ?? 0,
                ];
            }
            $processed += count($rows);
            $this->aeoResource->upsertMany($rows, ['sku', 'product_name', 'revenue', 'order_qty']);
        }

        return $processed;
    }

    /**
     * Aggregate lifetime revenue and units per product from order items.
     * parent_item_id IS NULL avoids double-counting configurable children.
     *
     * @return array<int, array{revenue:float, qty:int}>
     */
    private function buildRevenueMap(): array
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName('sales_order_item');

        $select = $connection->select()
            ->from(
                $table,
                [
                    'product_id' => 'product_id',
                    'revenue' => new \Zend_Db_Expr('SUM(base_row_total)'),
                    'qty' => new \Zend_Db_Expr('SUM(qty_ordered)'),
                ]
            )
            ->where('parent_item_id IS NULL')
            ->where('product_id IS NOT NULL')
            ->group('product_id');

        $map = [];
        foreach ($connection->fetchAll($select) as $row) {
            $map[(int) $row['product_id']] = [
                'revenue' => (float) $row['revenue'],
                'qty' => (int) $row['qty'],
            ];
        }
        return $map;
    }
}
