<?php
/**
 * RequestDesk AEO - Product Content DTO
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Model\Score;

/**
 * The extracted, scorer-ready view of a product page. Built by
 * ProductContentExtractor and consumed by every scorer, so extraction happens
 * once regardless of backend.
 */
class ProductContent
{
    /**
     * @param int $productId
     * @param string $sku
     * @param string $name
     * @param string $rawHtml Description + short description, tags intact (for structure/heading detection)
     * @param string $plainText Same content, tags stripped (for word count / text signals)
     * @param int $wordCount
     * @param int|null $updatedAtTimestamp Product updated_at as a unix timestamp, or null if unknown
     * @param array<string, string> $attributes Front-visible spec attributes, label => value
     */
    public function __construct(
        private readonly int $productId,
        private readonly string $sku,
        private readonly string $name,
        private readonly string $rawHtml,
        private readonly string $plainText,
        private readonly int $wordCount,
        private readonly ?int $updatedAtTimestamp,
        private readonly array $attributes
    ) {
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getRawHtml(): string
    {
        return $this->rawHtml;
    }

    public function getPlainText(): string
    {
        return $this->plainText;
    }

    public function getWordCount(): int
    {
        return $this->wordCount;
    }

    public function getUpdatedAtTimestamp(): ?int
    {
        return $this->updatedAtTimestamp;
    }

    /**
     * @return array<string, string>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }
}
