<?php
/**
 * RequestDesk AEO - Product Content Extractor
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Model\Score;

use Magento\Catalog\Model\Product;
use Psr\Log\LoggerInterface;

/**
 * Turns a product into the scorer-ready ProductContent DTO.
 */
class ProductContentExtractor
{
    /**
     * Attribute codes that are technically front-visible but carry no
     * descriptive/citation value, so they are excluded from the spec set.
     *
     * @var string[]
     */
    private const SKIP_ATTRIBUTES = [
        'status',
        'visibility',
        'tax_class_id',
        'quantity_and_stock_status',
        'url_key',
    ];

    /**
     * @param ProductContentFactory $productContentFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ProductContentFactory $productContentFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Build the content DTO for a product.
     *
     * @param Product $product
     * @return ProductContent
     */
    public function extract(Product $product): ProductContent
    {
        $description = (string) $product->getData('description');
        $shortDescription = (string) $product->getData('short_description');
        $rawHtml = trim($description . "\n" . $shortDescription);

        $plainText = trim((string) preg_replace('/\s+/', ' ', strip_tags($rawHtml)));
        $wordCount = $plainText === '' ? 0 : str_word_count($plainText);

        $updatedAt = $product->getUpdatedAt();
        $updatedTs = $updatedAt ? (strtotime($updatedAt) ?: null) : null;

        return $this->productContentFactory->create([
            'productId' => (int) $product->getId(),
            'sku' => (string) $product->getSku(),
            'name' => (string) $product->getName(),
            'rawHtml' => $rawHtml,
            'plainText' => $plainText,
            'wordCount' => $wordCount,
            'updatedAtTimestamp' => $updatedTs,
            'attributes' => $this->extractAttributes($product),
        ]);
    }

    /**
     * Collect front-visible spec attributes as label => value.
     *
     * @param Product $product
     * @return array<string, string>
     */
    private function extractAttributes(Product $product): array
    {
        $specs = [];
        try {
            foreach ($product->getAttributes() as $attribute) {
                $code = $attribute->getAttributeCode();
                if (in_array($code, self::SKIP_ATTRIBUTES, true)) {
                    continue;
                }
                if (!$attribute->getIsVisibleOnFront()) {
                    continue;
                }
                $value = $attribute->getFrontend()->getValue($product);
                if (is_array($value)) {
                    $value = implode(', ', $value);
                }
                $value = trim((string) $value);
                if ($value === '' || $value === 'No') {
                    continue;
                }
                $label = (string) $attribute->getDefaultFrontendLabel();
                if ($label !== '') {
                    $specs[$label] = $value;
                }
            }
        } catch (\Throwable $e) {
            $this->logger->warning('RequestDesk AEO: attribute extraction failed', [
                'product_id' => $product->getId(),
                'error' => $e->getMessage(),
            ]);
        }
        return $specs;
    }
}
