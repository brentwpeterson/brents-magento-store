<?php
/**
 * RequestDesk AEO - Data Collection
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Model\ResourceModel\AeoData;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use RequestDesk\Aeo\Model\AeoData;
use RequestDesk\Aeo\Model\ResourceModel\AeoData as AeoDataResource;

/**
 * Collection of AEO records.
 */
class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'entity_id';

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(AeoData::class, AeoDataResource::class);
    }
}
