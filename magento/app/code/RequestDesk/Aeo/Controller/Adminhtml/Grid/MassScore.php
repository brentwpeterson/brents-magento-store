<?php
/**
 * RequestDesk AEO - Mass Score Controller
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Controller\Adminhtml\Grid;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Ui\Component\MassAction\Filter;
use RequestDesk\Aeo\Exception\ScoringException;
use RequestDesk\Aeo\Model\ResourceModel\AeoData\CollectionFactory;
use RequestDesk\Aeo\Service\ScoringService;

/**
 * Scores every product selected in the grid.
 */
class MassScore extends Action implements HttpPostActionInterface
{
    /**
     * @inheritdoc
     */
    public const ADMIN_RESOURCE = 'RequestDesk_Aeo::score';

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param ScoringService $scoringService
     */
    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly ScoringService $scoringService
    ) {
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Redirect
    {
        /** @var Redirect $redirect */
        $redirect = $this->resultRedirectFactory->create();

        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Could not read the selection: %1', $e->getMessage()));
            return $redirect->setPath('*/*/index');
        }

        $ok = 0;
        $failed = 0;
        foreach ($collection as $row) {
            $productId = (int) $row->getData('entity_id');
            try {
                $this->scoringService->score($productId);
                $ok++;
            } catch (ScoringException $e) {
                $failed++;
            }
        }

        if ($ok > 0) {
            $this->messageManager->addSuccessMessage(__('%1 product(s) scored.', $ok));
        }
        if ($failed > 0) {
            $this->messageManager->addErrorMessage(
                __('%1 product(s) could not be scored. Check the log and the scoring backend configuration.', $failed)
            );
        }

        return $redirect->setPath('*/*/index');
    }
}
