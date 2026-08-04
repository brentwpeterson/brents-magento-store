<?php
/**
 * RequestDesk AEO - Configuration Helper
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use RequestDesk\Aeo\Model\Config\Source\Backend;

/**
 * Reads RequestDesk AEO configuration.
 */
class Config extends AbstractHelper
{
    private const XML_PATH_ENABLED = 'requestdesk_aeo/general/enabled';
    private const XML_PATH_BACKEND = 'requestdesk_aeo/scoring/backend';
    private const XML_PATH_API_KEY = 'requestdesk_aeo/scoring/anthropic_api_key';
    private const XML_PATH_CLAUDE_MODEL = 'requestdesk_aeo/scoring/claude_model';
    private const XML_PATH_MIN_CONTENT = 'requestdesk_aeo/scoring/min_content_length';

    private const DEFAULT_CLAUDE_MODEL = 'claude-haiku-4-5-20251001';
    private const DEFAULT_MIN_CONTENT = 300;

    /**
     * @var EncryptorInterface
     */
    private EncryptorInterface $encryptor;

    /**
     * @param Context $context
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        Context $context,
        EncryptorInterface $encryptor
    ) {
        parent::__construct($context);
        $this->encryptor = $encryptor;
    }

    /**
     * Whether AEO scoring is enabled.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }

    /**
     * The configured scoring backend code (heuristic/claude/requestdesk).
     *
     * @return string
     */
    public function getBackend(): string
    {
        return (string) ($this->scopeConfig->getValue(self::XML_PATH_BACKEND) ?: Backend::HEURISTIC);
    }

    /**
     * The decrypted Anthropic API key, or empty string if unset.
     *
     * @return string
     */
    public function getAnthropicApiKey(): string
    {
        $encrypted = $this->scopeConfig->getValue(self::XML_PATH_API_KEY);
        if (empty($encrypted)) {
            return '';
        }
        return (string) $this->encryptor->decrypt($encrypted);
    }

    /**
     * The Claude model ID to use for the direct backend.
     *
     * @return string
     */
    public function getClaudeModel(): string
    {
        return (string) ($this->scopeConfig->getValue(self::XML_PATH_CLAUDE_MODEL) ?: self::DEFAULT_CLAUDE_MODEL);
    }

    /**
     * Minimum descriptive-text length before a product is flagged as thin.
     *
     * @return int
     */
    public function getMinContentLength(): int
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_MIN_CONTENT);
        return $value !== null ? (int) $value : self::DEFAULT_MIN_CONTENT;
    }
}
