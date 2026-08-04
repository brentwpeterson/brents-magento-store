<?php
/**
 * RequestDesk AEO - Status Source
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Options for the AEO row status column/filter.
 */
class Status implements OptionSourceInterface
{
    public const PENDING = 'pending';
    public const SCORED = 'scored';
    public const FAILED = 'failed';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::PENDING, 'label' => __('Not scored')],
            ['value' => self::SCORED, 'label' => __('Scored')],
            ['value' => self::FAILED, 'label' => __('Failed')],
        ];
    }
}
