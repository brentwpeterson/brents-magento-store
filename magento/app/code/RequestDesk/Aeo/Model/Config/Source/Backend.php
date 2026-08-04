<?php
/**
 * RequestDesk AEO - Scoring Backend Source
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Options for the scoring backend config field.
 */
class Backend implements OptionSourceInterface
{
    public const HEURISTIC = 'heuristic';
    public const CLAUDE = 'claude';
    public const REQUESTDESK = 'requestdesk';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::HEURISTIC, 'label' => __('Local Heuristic (free, offline)')],
            ['value' => self::CLAUDE, 'label' => __('Claude (direct, your Anthropic key)')],
            ['value' => self::REQUESTDESK, 'label' => __('RequestDesk (coming soon)')],
        ];
    }
}
