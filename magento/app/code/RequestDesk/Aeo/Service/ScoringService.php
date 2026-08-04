<?php
/**
 * RequestDesk AEO - Scoring Service
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Service;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;
use RequestDesk\Aeo\Api\Data\ScoreResultInterface;
use RequestDesk\Aeo\Exception\ScoringException;
use RequestDesk\Aeo\Model\ResourceModel\AeoData as AeoDataResource;
use RequestDesk\Aeo\Model\Score\ProductContentExtractor;
use RequestDesk\Aeo\Model\Scorer\ScorerProvider;

/**
 * Scores a single product with the configured backend and persists the result.
 */
class ScoringService
{
    /**
     * @param ProductRepositoryInterface $productRepository
     * @param ProductContentExtractor $contentExtractor
     * @param ScorerProvider $scorerProvider
     * @param AeoDataResource $aeoResource
     * @param Json $json
     * @param DateTime $date
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly ProductContentExtractor $contentExtractor,
        private readonly ScorerProvider $scorerProvider,
        private readonly AeoDataResource $aeoResource,
        private readonly Json $json,
        private readonly DateTime $date,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Score a product by id and store the result.
     *
     * @param int $productId
     * @return ScoreResultInterface
     * @throws ScoringException
     */
    public function score(int $productId): ScoreResultInterface
    {
        try {
            $product = $this->productRepository->getById($productId);
        } catch (\Throwable $e) {
            throw new ScoringException(__('Product %1 could not be loaded: %2', $productId, $e->getMessage()), $e);
        }

        $sku = (string) $product->getSku();
        $name = (string) $product->getName();
        $now = $this->date->gmtDate();

        try {
            $content = $this->contentExtractor->extract($product);
            $result = $this->scorerProvider->get()->score($content);
        } catch (ScoringException $e) {
            $this->aeoResource->upsertMany(
                [[
                    'entity_id' => $productId,
                    'sku' => $sku,
                    'product_name' => $name,
                    'status' => 'failed',
                    'last_analyzed' => $now,
                ]],
                ['sku', 'product_name', 'status', 'last_analyzed']
            );
            $this->logger->warning('RequestDesk AEO: scoring failed', [
                'product_id' => $productId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        $this->aeoResource->upsertMany(
            [[
                'entity_id' => $productId,
                'sku' => $sku,
                'product_name' => $name,
                'aeo_score' => $result->getScore(),
                'backend_used' => $result->getBackend(),
                'categories_json' => $this->json->serialize($result->getCategories()),
                'suggestions_json' => $this->json->serialize($result->getSuggestions()),
                'status' => 'scored',
                'last_analyzed' => $now,
            ]],
            ['sku', 'product_name', 'aeo_score', 'backend_used', 'categories_json', 'suggestions_json', 'status', 'last_analyzed']
        );

        return $result;
    }
}
