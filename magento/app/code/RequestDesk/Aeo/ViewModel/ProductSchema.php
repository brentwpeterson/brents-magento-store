<?php
/**
 * RequestDesk AEO - Product Schema ViewModel
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\ViewModel;

use Magento\Catalog\Model\Product;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use RequestDesk\Aeo\Helper\Config;
use RequestDesk\Qa\Model\QaLinkResolver;

/**
 * Theme-agnostic source of the AEO JSON-LD for the current product page. Both
 * the Luma and Hyva templates render whatever getJsonLd() returns, so the
 * schema logic lives here once and neither theme reimplements it.
 *
 * Emits Product structured data today. FAQPage is appended automatically once
 * FAQ pairs are available for the product (getFaqPairs), so no template change
 * is needed when that data source lands.
 */
class ProductSchema implements ArgumentInterface
{
    /**
     * @param Registry $registry
     * @param StoreManagerInterface $storeManager
     * @param Json $json
     * @param Config $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Registry $registry,
        private readonly StoreManagerInterface $storeManager,
        private readonly Json $json,
        private readonly Config $config,
        private readonly LoggerInterface $logger,
        private readonly QaLinkResolver $qaLinkResolver
    ) {
    }

    /**
     * The JSON-LD payload for the current product, or '' when there is nothing
     * to render (module disabled, no current product, or an error).
     *
     * @return string
     */
    public function getJsonLd(): string
    {
        if (!$this->config->isEnabled()) {
            return '';
        }

        $product = $this->getCurrentProduct();
        if ($product === null) {
            return '';
        }

        try {
            $nodes = [$this->buildProductNode($product)];

            $faqNode = $this->buildFaqNode($product);
            if ($faqNode !== null) {
                $nodes[] = $faqNode;
            }

            // A single node renders bare; multiple nodes use @graph.
            $payload = count($nodes) === 1 ? $nodes[0] : ['@context' => 'https://schema.org', '@graph' => $nodes];

            return $this->json->serialize($payload);
        } catch (\Throwable $e) {
            $this->logger->warning('RequestDesk AEO: schema build failed', [
                'product_id' => $product->getId(),
                'error' => $e->getMessage(),
            ]);
            return '';
        }
    }

    /**
     * The current catalog product, or null if none is registered.
     *
     * @return Product|null
     */
    private function getCurrentProduct(): ?Product
    {
        $product = $this->registry->registry('current_product');
        return $product instanceof Product ? $product : null;
    }

    /**
     * Build the schema.org Product node from product data.
     *
     * @param Product $product
     * @return array<string, mixed>
     */
    private function buildProductNode(Product $product): array
    {
        $node = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => (string) $product->getName(),
            'sku' => (string) $product->getSku(),
            'url' => $product->getProductUrl(),
        ];

        $description = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $product->getData('description'))));
        if ($description !== '') {
            $node['description'] = $description;
        }

        $image = $this->getImageUrl($product);
        if ($image !== '') {
            $node['image'] = $image;
        }

        $offer = $this->buildOffer($product);
        if ($offer !== []) {
            $node['offers'] = $offer;
        }

        $rating = $this->buildAggregateRating($product);
        if ($rating !== []) {
            $node['aggregateRating'] = $rating;
        }

        return $node;
    }

    /**
     * Build the Offer node (price, currency, availability).
     *
     * @param Product $product
     * @return array<string, mixed>
     */
    private function buildOffer(Product $product): array
    {
        try {
            $price = (float) $product->getFinalPrice();
            $currency = $this->storeManager->getStore()->getCurrentCurrencyCode();
            $availability = $product->isSalable()
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock';

            return [
                '@type' => 'Offer',
                'price' => number_format($price, 2, '.', ''),
                'priceCurrency' => $currency,
                'availability' => $availability,
                'url' => $product->getProductUrl(),
            ];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Build the AggregateRating node when the product has reviews.
     * Left empty here; wired to the review summary when review display is added.
     *
     * @param Product $product
     * @return array<string, mixed>
     */
    private function buildAggregateRating(Product $product): array
    {
        // Placeholder: reviews are not yet a scoring/display input. When they
        // are, populate ratingValue/reviewCount here and the node emits itself.
        return [];
    }

    /**
     * Build the FAQPage node from stored FAQ pairs, or null when there are none.
     *
     * @param Product $product
     * @return array<string, mixed>|null
     */
    private function buildFaqNode(Product $product): ?array
    {
        $pairs = $this->getFaqPairs($product);
        if (count($pairs) < 1) {
            return null;
        }

        $entities = [];
        foreach ($pairs as $pair) {
            $question = trim((string) ($pair['question'] ?? ''));
            $answer = trim((string) ($pair['answer'] ?? ''));
            if ($question === '' || $answer === '') {
                continue;
            }
            $entities[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
            ];
        }

        if ($entities === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    /**
     * FAQ pairs for the product. Empty until a FAQ data source is added; the
     * FAQPage schema activates automatically once this returns pairs.
     *
     * @param Product $product
     * @return array<int, array{question:string, answer:string}>
     */
    private function getFaqPairs(Product $product): array
    {
        return $this->qaLinkResolver->getPairsFor(QaLinkResolver::ENTITY_PRODUCT, (int) $product->getId());
    }

    /**
     * Absolute URL of the product's base image, or '' if none.
     *
     * @param Product $product
     * @return string
     */
    private function getImageUrl(Product $product): string
    {
        try {
            $image = (string) $product->getImage();
            if ($image === '' || $image === 'no_selection') {
                return '';
            }
            $mediaUrl = $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
            return rtrim($mediaUrl, '/') . '/catalog/product' . $image;
        } catch (\Throwable $e) {
            return '';
        }
    }
}
