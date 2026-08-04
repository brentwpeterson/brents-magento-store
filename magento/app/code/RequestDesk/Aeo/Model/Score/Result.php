<?php
/**
 * RequestDesk AEO - Score Result
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Model\Score;

use RequestDesk\Aeo\Api\Data\ScoreResultInterface;

/**
 * Plain value object holding a normalized score result.
 */
class Result implements ScoreResultInterface
{
    private int $score = 0;

    /** @var array<string, array{score:int, summary:string}> */
    private array $categories = [];

    /** @var string[] */
    private array $suggestions = [];

    private string $backend = '';

    /**
     * @inheritdoc
     */
    public function getScore(): int
    {
        return $this->score;
    }

    /**
     * @inheritdoc
     */
    public function setScore(int $score): ScoreResultInterface
    {
        $this->score = max(0, min(100, $score));
        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getCategories(): array
    {
        return $this->categories;
    }

    /**
     * @inheritdoc
     */
    public function setCategories(array $categories): ScoreResultInterface
    {
        $this->categories = $categories;
        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getSuggestions(): array
    {
        return $this->suggestions;
    }

    /**
     * @inheritdoc
     */
    public function setSuggestions(array $suggestions): ScoreResultInterface
    {
        $this->suggestions = array_values($suggestions);
        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getBackend(): string
    {
        return $this->backend;
    }

    /**
     * @inheritdoc
     */
    public function setBackend(string $backend): ScoreResultInterface
    {
        $this->backend = $backend;
        return $this;
    }
}
