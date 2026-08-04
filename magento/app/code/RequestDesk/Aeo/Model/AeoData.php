<?php
/**
 * RequestDesk AEO - Data Model
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Model;

use Magento\Framework\Model\AbstractModel;
use RequestDesk\Aeo\Model\ResourceModel\AeoData as AeoDataResource;

/**
 * One AEO record per product.
 */
class AeoData extends AbstractModel
{
    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(AeoDataResource::class);
    }
}
