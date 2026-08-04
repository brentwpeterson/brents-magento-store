<?php
/**
 * RequestDesk AEO - Sync Catalog Console Command
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Console\Command;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use RequestDesk\Aeo\Service\CatalogSyncService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `bin/magento requestdesk:aeo:sync` — seed/refresh AEO rows with revenue.
 */
class SyncCatalogCommand extends Command
{
    /**
     * @param CatalogSyncService $catalogSyncService
     * @param State $state
     * @param string|null $name
     */
    public function __construct(
        private readonly CatalogSyncService $catalogSyncService,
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
        $this->setName('requestdesk:aeo:sync');
        $this->setDescription('Sync the product catalog into the AEO table with a revenue snapshot.');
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

        $output->writeln('<info>Syncing catalog into RequestDesk AEO...</info>');
        $processed = $this->catalogSyncService->sync();
        $output->writeln(sprintf('<info>Done. %d product(s) synced.</info>', $processed));

        return Command::SUCCESS;
    }
}
