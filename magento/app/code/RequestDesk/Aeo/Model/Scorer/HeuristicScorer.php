<?php
/**
 * RequestDesk AEO - Local Heuristic Scorer
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Model\Scorer;

use RequestDesk\Aeo\Api\ScorerInterface;
use RequestDesk\Aeo\Api\Data\ScoreResultInterface;
use RequestDesk\Aeo\Api\Data\ScoreResultInterfaceFactory;
use RequestDesk\Aeo\Model\Config\Source\Backend;
use RequestDesk\Aeo\Model\Score\ProductContent;

/**
 * Free, offline scorer. Ports the RequestDesk WordPress 100-point AEO rubric to
 * product pages, sourcing inputs from the description, short description and
 * spec attributes. All heading/structure detection is HTML-based and consistent
 * (the WordPress version scored on HTML but diagnosed on Markdown, which made
 * its breakdown disagree with its own score — that bug is not reproduced here).
 *
 * Buckets (max 100):
 *   qa_pairs           25  - 5 pts per Q&A pair
 *   product_schema     20  - FAQ readiness (10) + spec readiness (10)
 *   citation_potential 20  - 4 pts per distinct statistic
 *   freshness          15  - scaled by how recently the product was updated
 *   content_analysis   20  - question headings (8) + structure (7) + length (5)
 *
 * Product pages are short by nature, so most PDPs score low here. That is the
 * intended signal: a low score is the cue to develop supporting content.
 */
class HeuristicScorer implements ScorerInterface
{
    private const MAX_QA = 25;
    private const MAX_SCHEMA = 20;
    private const MAX_CITATION = 20;
    private const MAX_FRESHNESS = 15;
    private const MAX_CONTENT = 20;

    /**
     * @param ScoreResultInterfaceFactory $resultFactory
     */
    public function __construct(
        private readonly ScoreResultInterfaceFactory $resultFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return Backend::HEURISTIC;
    }

    /**
     * @inheritdoc
     */
    public function score(ProductContent $content): ScoreResultInterface
    {
        $rawHtml = $content->getRawHtml();
        $attributeValues = array_values($content->getAttributes());

        $qaCount = $this->countQaPairs($rawHtml);
        $questionHeadings = $this->countQuestionHeadings($rawHtml);
        $hasStructure = $this->hasClearStructure($rawHtml);
        $attrCount = count($content->getAttributes());
        $statCount = $this->countStatistics($content->getPlainText(), $attributeValues);

        // qa_pairs
        $qaScore = min(self::MAX_QA, $qaCount * 5);

        // product_schema — partial credit for FAQ readiness and spec richness
        $faqReady = $qaCount >= 2 ? 10 : 0;
        $specReady = $attrCount >= 3 ? 10 : ($attrCount >= 1 ? 5 : 0);
        $schemaScore = min(self::MAX_SCHEMA, $faqReady + $specReady);

        // citation_potential
        $citationScore = min(self::MAX_CITATION, $statCount * 4);

        // freshness
        [$freshnessScore, $freshnessSummary] = $this->scoreFreshness($content->getUpdatedAtTimestamp());

        // content_analysis
        $contentScore = ($questionHeadings > 0 ? 8 : 0)
            + ($hasStructure ? 7 : 0)
            + ($content->getWordCount() > 500 ? 5 : 0);

        $categories = [
            ScoreResultInterface::QA_PAIRS => [
                'score' => $qaScore,
                'summary' => sprintf('%d Q&A pair(s) detected.', $qaCount),
            ],
            ScoreResultInterface::PRODUCT_SCHEMA => [
                'score' => $schemaScore,
                'summary' => sprintf(
                    'FAQ readiness %s; %d spec attribute(s).',
                    $qaCount >= 2 ? 'yes' : 'no',
                    $attrCount
                ),
            ],
            ScoreResultInterface::CITATION_POTENTIAL => [
                'score' => $citationScore,
                'summary' => sprintf('%d citable statistic(s) found.', $statCount),
            ],
            ScoreResultInterface::FRESHNESS => [
                'score' => $freshnessScore,
                'summary' => $freshnessSummary,
            ],
            ScoreResultInterface::CONTENT_ANALYSIS => [
                'score' => $contentScore,
                'summary' => sprintf(
                    '%d word(s); %s headings; structure %s.',
                    $content->getWordCount(),
                    $questionHeadings > 0 ? 'question' : 'no question',
                    $hasStructure ? 'clear' : 'thin'
                ),
            ],
        ];

        $overall = (int) round(
            $qaScore + $schemaScore + $citationScore + $freshnessScore + $contentScore
        );

        /** @var ScoreResultInterface $result */
        $result = $this->resultFactory->create();
        $result->setBackend($this->getCode())
            ->setScore($overall)
            ->setCategories($categories)
            ->setSuggestions($this->buildSuggestions($categories));

        return $result;
    }

    /**
     * Count Q&A pairs: question headings plus explicit "Q:" markers.
     *
     * @param string $rawHtml
     * @return int
     */
    private function countQaPairs(string $rawHtml): int
    {
        $questionHeadings = $this->countQuestionHeadings($rawHtml);
        $qMarkers = preg_match_all('/(?:^|>)\s*Q\s*[:.]/i', $rawHtml);
        return $questionHeadings + (int) $qMarkers;
    }

    /**
     * Count HTML headings whose text contains a question mark.
     *
     * @param string $rawHtml
     * @return int
     */
    private function countQuestionHeadings(string $rawHtml): int
    {
        if (!preg_match_all('/<h[1-6][^>]*>(.*?)<\/h[1-6]>/is', $rawHtml, $matches)) {
            return 0;
        }
        $count = 0;
        foreach ($matches[1] as $headingText) {
            if (str_contains($headingText, '?')) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Whether the content has a clear, machine-readable structure.
     *
     * @param string $rawHtml
     * @return bool
     */
    private function hasClearStructure(string $rawHtml): bool
    {
        $headings = preg_match_all('/<h[1-6][^>]*>/i', $rawHtml);
        $paragraphs = preg_match_all('/<p[^>]*>/i', $rawHtml);
        $lists = preg_match_all('/<(ul|ol)[^>]*>/i', $rawHtml);

        return ($headings >= 2 && $paragraphs >= 3) || $lists >= 1;
    }

    /**
     * Count distinct citable statistics in the text and spec values.
     *
     * @param string $plainText
     * @param string[] $attributeValues
     * @return int
     */
    private function countStatistics(string $plainText, array $attributeValues): int
    {
        $haystack = $plainText . ' ' . implode(' ', $attributeValues);
        $found = [];

        $patterns = [
            '/\d+(?:\.\d+)?\s?%/',                                                   // percentages
            '/\$\s?\d+(?:[\.,]\d+)?/',                                               // money
            '/\b\d+(?:\.\d+)?\s?(?:mm|cm|m|kg|g|lb|oz|in|ft|ml|l|gb|mb|tb|hz|w|v|mah|px|"|\')\b/i', // measures
            '/\b\d{2,}\b/',                                                          // bare multi-digit numbers
        ];
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $haystack, $m)) {
                foreach ($m[0] as $hit) {
                    $found[strtolower(trim($hit))] = true;
                }
            }
        }
        return count($found);
    }

    /**
     * Score freshness from the product's last-updated timestamp.
     *
     * @param int|null $updatedTs
     * @return array{0:int,1:string}
     */
    private function scoreFreshness(?int $updatedTs): array
    {
        if ($updatedTs === null) {
            return [0, 'Update date unknown.'];
        }
        $ageDays = (int) floor((time() - $updatedTs) / 86400);
        if ($ageDays <= 30) {
            return [self::MAX_FRESHNESS, sprintf('Updated %d day(s) ago.', max(0, $ageDays))];
        }
        if ($ageDays <= 90) {
            return [12, sprintf('Updated %d day(s) ago.', $ageDays)];
        }
        if ($ageDays <= 180) {
            return [9, sprintf('Updated %d day(s) ago.', $ageDays)];
        }
        if ($ageDays <= 365) {
            return [6, sprintf('Updated %d day(s) ago.', $ageDays)];
        }
        return [3, sprintf('Not updated in %d day(s).', $ageDays)];
    }

    /**
     * Build deterministic gap-to-max recommendations.
     *
     * @param array<string, array{score:int, summary:string}> $categories
     * @return string[]
     */
    private function buildSuggestions(array $categories): array
    {
        $suggestions = [];

        $qa = $categories[ScoreResultInterface::QA_PAIRS]['score'];
        if ($qa < self::MAX_QA) {
            $needed = (int) ceil((self::MAX_QA - $qa) / 5);
            $suggestions[] = sprintf(
                'Add %d more Q&A pair(s) to the description as question headings (+%d points).',
                $needed,
                $needed * 5
            );
        }

        if ($categories[ScoreResultInterface::PRODUCT_SCHEMA]['score'] < self::MAX_SCHEMA) {
            $suggestions[] = 'Add FAQ content and fill in more spec attributes so the page can emit rich FAQ and Product schema.';
        }

        $citation = $categories[ScoreResultInterface::CITATION_POTENTIAL]['score'];
        if ($citation < self::MAX_CITATION) {
            $suggestions[] = 'Add specifics — dimensions, quantities, percentages, ratings. Concrete numbers are what buyers and AI engines cite.';
        }

        if ($categories[ScoreResultInterface::FRESHNESS]['score'] < self::MAX_FRESHNESS) {
            $suggestions[] = 'Refresh this page — updated copy signals freshness to answer engines.';
        }

        $contentAnalysis = $categories[ScoreResultInterface::CONTENT_ANALYSIS]['score'];
        if ($contentAnalysis < self::MAX_CONTENT) {
            $suggestions[] = 'Expand the description past 500 words, add question-style headings, and use paragraphs or lists for a clear structure.';
        }

        return $suggestions;
    }
}
