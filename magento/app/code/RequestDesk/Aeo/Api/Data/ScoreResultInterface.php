<?php
/**
 * RequestDesk AEO - Score Result Interface
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Api\Data;

/**
 * Normalized result every scoring backend returns.
 *
 * The five categories are the shared AEO dimensions used across the RequestDesk
 * tooling (WordPress heuristic buckets and the RequestDesk discoverability
 * engine): qa_pairs, product_schema, citation_potential, freshness,
 * content_analysis. Each category is ['score' => int, 'summary' => string].
 */
interface ScoreResultInterface
{
    public const QA_PAIRS = 'qa_pairs';
    public const PRODUCT_SCHEMA = 'product_schema';
    public const CITATION_POTENTIAL = 'citation_potential';
    public const FRESHNESS = 'freshness';
    public const CONTENT_ANALYSIS = 'content_analysis';

    /**
     * Overall AEO score, 0-100.
     *
     * @return int
     */
    public function getScore(): int;

    /**
     * @param int $score
     * @return $this
     */
    public function setScore(int $score): self;

    /**
     * Per-category sub-scores keyed by the category constants above.
     *
     * @return array<string, array{score:int, summary:string}>
     */
    public function getCategories(): array;

    /**
     * @param array<string, array{score:int, summary:string}> $categories
     * @return $this
     */
    public function setCategories(array $categories): self;

    /**
     * Human-readable recommendations to raise the score.
     *
     * @return string[]
     */
    public function getSuggestions(): array;

    /**
     * @param string[] $suggestions
     * @return $this
     */
    public function setSuggestions(array $suggestions): self;

    /**
     * The backend code that produced this result (heuristic/claude/requestdesk).
     *
     * @return string
     */
    public function getBackend(): string;

    /**
     * @param string $backend
     * @return $this
     */
    public function setBackend(string $backend): self;
}
