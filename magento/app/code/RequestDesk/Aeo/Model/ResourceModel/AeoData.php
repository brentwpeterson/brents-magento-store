<?php
/**
 * RequestDesk AEO - Data Resource Model
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Resource model for requestdesk_aeo_data. The primary key (entity_id) is the
 * product id, not an auto-increment, so upserts go through insertOnDuplicate.
 */
class AeoData extends AbstractDb
{
    /**
     * @var bool
     */
    protected $_isPkAutoIncrement = false;

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init('requestdesk_aeo_data', 'entity_id');
    }

    /**
     * Insert or update rows, updating only the given columns on duplicate.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param string[] $updateColumns
     * @return int Number of affected rows
     */
    public function upsertMany(array $rows, array $updateColumns): int
    {
        if (empty($rows)) {
            return 0;
        }
        $connection = $this->getConnection();
        return $connection->insertOnDuplicate($this->getMainTable(), $rows, $updateColumns);
    }
}
