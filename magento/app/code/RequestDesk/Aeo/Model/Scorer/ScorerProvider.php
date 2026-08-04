<?php
/**
 * RequestDesk AEO - Scorer Provider
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Model\Scorer;

use RequestDesk\Aeo\Api\ScorerInterface;
use RequestDesk\Aeo\Exception\ScoringException;
use RequestDesk\Aeo\Helper\Config;
use RequestDesk\Aeo\Model\Config\Source\Backend;

/**
 * Resolves the configured backend code to a registered scorer. Backends are
 * wired in di.xml, so adding one (e.g. the RequestDesk provider) is a config
 * change, not a change to this class.
 */
class ScorerProvider
{
    /**
     * @param Config $config
     * @param array<string, ScorerInterface> $scorers
     */
    public function __construct(
        private readonly Config $config,
        private readonly array $scorers = []
    ) {
    }

    /**
     * Get the scorer for the configured backend.
     *
     * @return ScorerInterface
     * @throws ScoringException
     */
    public function get(): ScorerInterface
    {
        return $this->getByCode($this->config->getBackend());
    }

    /**
     * Get a scorer by explicit backend code.
     *
     * @param string $code
     * @return ScorerInterface
     * @throws ScoringException
     */
    public function getByCode(string $code): ScorerInterface
    {
        if (isset($this->scorers[$code]) && $this->scorers[$code] instanceof ScorerInterface) {
            return $this->scorers[$code];
        }

        if ($code === Backend::REQUESTDESK) {
            throw new ScoringException(
                __('The RequestDesk scoring backend is coming soon. Choose Local Heuristic or Claude for now.')
            );
        }

        throw new ScoringException(__('No scorer is registered for backend "%1".', $code));
    }
}
