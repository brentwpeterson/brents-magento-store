<?php
/**
 * RequestDesk AEO - Score Console Command
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Console\Command;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use RequestDesk\Aeo\Exception\ScoringException;
use RequestDesk\Aeo\Model\ResourceModel\AeoData\CollectionFactory;
use RequestDesk\Aeo\Service\ScoringService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `bin/magento requestdesk:aeo:score` — score products with the configured
 * backend. With no --id, scores the highest-revenue unscored products first.
 */
class ScoreCommand extends Command
{
    private const OPT_ID = 'id';
    private const OPT_LIMIT = 'limit';
    private const OPT_RESCORE = 'rescore';

    /**
     * @param ScoringService $scoringService
     * @param CollectionFactory $collectionFactory
     * @param State $state
     * @param string|null $name
     */
    public function __construct(
        private readonly ScoringService $scoringService,
        private readonly CollectionFactory $collectionFactory,
        private readonly State $state,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('requestdesk:aeo:score');
        $this->setDescription('Score product pages for AEO using the configured backend.');
        $this->addOption(self::OPT_ID, 'i', InputOption::VALUE_REQUIRED, 'Score a single product entity id');
        $this->addOption(self::OPT_LIMIT, 'l', InputOption::VALUE_REQUIRED, 'Max products to score (default 50)', '50');
        $this->addOption(self::OPT_RESCORE, 'r', InputOption::VALUE_NONE, 'Re-score already-scored products too');
        parent::configure();
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $this->state->setAreaCode(Area::AREA_ADMINHTML);
        } catch (\Throwable $e) {
            // Area already set — safe to continue.
        }

        $id = $input->getOption(self::OPT_ID);
        if ($id !== null) {
            return $this->scoreOne((int) $id, $output);
        }

        return $this->scoreBatch(
            (int) $input->getOption(self::OPT_LIMIT),
            (bool) $input->getOption(self::OPT_RESCORE),
            $output
        );
    }

    /**
     * Score a single product and print its breakdown.
     *
     * @param int $productId
     * @param OutputInterface $output
     * @return int
     */
    private function scoreOne(int $productId, OutputInterface $output): int
    {
        try {
            $result = $this->scoringService->score($productId);
        } catch (ScoringException $e) {
            $output->writeln(sprintf('<error>Product %d: %s</error>', $productId, $e->getMessage()));
            return Command::FAILURE;
        }

        $output->writeln(sprintf(
            '<info>Product %d scored %d/100 via %s</info>',
            $productId,
            $result->getScore(),
            $result->getBackend()
        ));
        foreach ($result->getCategories() as $key => $category) {
            $output->writeln(sprintf('  %-20s %3d  %s', $key, $category['score'], $category['summary']));
        }
        foreach ($result->getSuggestions() as $suggestion) {
            $output->writeln('  - ' . $suggestion);
        }

        return Command::SUCCESS;
    }

    /**
     * Score a batch of products, highest revenue first.
     *
     * @param int $limit
     * @param bool $rescore
     * @param OutputInterface $output
     * @return int
     */
    private function scoreBatch(int $limit, bool $rescore, OutputInterface $output): int
    {
        $limit = $limit > 0 ? $limit : 50;

        $collection = $this->collectionFactory->create();
        if (!$rescore) {
            $collection->addFieldToFilter('status', ['in' => ['pending', 'failed']]);
        }
        $collection->addOrder('revenue', 'DESC');
        $collection->setPageSize($limit);

        if ($collection->getSize() === 0) {
            $output->writeln('<comment>No products to score. Run requestdesk:aeo:sync first, or pass --rescore.</comment>');
            return Command::SUCCESS;
        }

        $ok = 0;
        $failed = 0;
        foreach ($collection as $row) {
            $productId = (int) $row->getData('entity_id');
            try {
                $result = $this->scoringService->score($productId);
                $ok++;
                $output->writeln(sprintf('  %d  %3d/100  %s', $productId, $result->getScore(), $row->getData('sku')));
            } catch (ScoringException $e) {
                $failed++;
                $output->writeln(sprintf('  <error>%d  FAILED  %s</error>', $productId, $e->getMessage()));
            }
        }

        $output->writeln(sprintf('<info>Scored %d product(s), %d failed.</info>', $ok, $failed));

        return $failed > 0 && $ok === 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
