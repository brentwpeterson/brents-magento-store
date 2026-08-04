<?php
/**
 * RequestDesk AEO - Scorer Interface
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Api;

use RequestDesk\Aeo\Api\Data\ScoreResultInterface;
use RequestDesk\Aeo\Model\Score\ProductContent;

/**
 * A scoring backend. Implementations are registered in di.xml under
 * ScorerProvider and selected by the configured backend code.
 */
interface ScorerInterface
{
    /**
     * The backend code this scorer answers to (heuristic/claude/requestdesk).
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Score a product's content.
     *
     * @param ProductContent $content
     * @return ScoreResultInterface
     * @throws \RequestDesk\Aeo\Exception\ScoringException
     */
    public function score(ProductContent $content): ScoreResultInterface;
}
