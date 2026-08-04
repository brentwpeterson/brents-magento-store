<?php
/**
 * RequestDesk AEO - Scoring Exception
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * Thrown when a scoring backend cannot produce a result.
 */
class ScoringException extends LocalizedException
{
}
