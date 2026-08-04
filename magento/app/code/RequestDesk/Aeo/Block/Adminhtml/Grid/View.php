<?php
/**
 * RequestDesk AEO - Score Detail Block
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Block\Adminhtml\Grid;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Serialize\Serializer\Json;
use RequestDesk\Aeo\Model\AeoData;
use RequestDesk\Aeo\Model\AeoDataFactory;
use RequestDesk\Aeo\Model\ResourceModel\AeoData as AeoDataResource;

/**
 * Supplies the score breakdown for one product to the detail template.
 */
class View extends Template
{
    /**
     * @var AeoData|null
     */
    private ?AeoData $record = null;

    /**
     * @param Context $context
     * @param AeoDataFactory $aeoDataFactory
     * @param AeoDataResource $aeoResource
     * @param Json $json
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly AeoDataFactory $aeoDataFactory,
        private readonly AeoDataResource $aeoResource,
        private readonly Json $json,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Load (once) the AEO record for the requested product id.
     *
     * @return AeoData
     */
    public function getRecord(): AeoData
    {
        if ($this->record === null) {
            $id = (int) $this->getRequest()->getParam('id');
            $this->record = $this->aeoDataFactory->create();
            $this->aeoResource->load($this->record, $id);
        }
        return $this->record;
    }

    /**
     * Decoded per-category sub-scores.
     *
     * @return array<string, array{score:int, summary:string}>
     */
    public function getCategories(): array
    {
        $raw = (string) $this->getRecord()->getData('categories_json');
        if ($raw === '') {
            return [];
        }
        try {
            $decoded = $this->json->unserialize($raw);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Decoded recommendations.
     *
     * @return string[]
     */
    public function getSuggestions(): array
    {
        $raw = (string) $this->getRecord()->getData('suggestions_json');
        if ($raw === '') {
            return [];
        }
        try {
            $decoded = $this->json->unserialize($raw);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * URL back to the grid.
     *
     * @return string
     */
    public function getBackUrl(): string
    {
        return $this->getUrl('requestdesk_aeo/grid/index');
    }

    /**
     * Human label for a category key.
     *
     * @param string $key
     * @return string
     */
    public function labelForCategory(string $key): string
    {
        return ucwords(str_replace('_', ' ', $key));
    }
}
