<?php
/**
 * RequestDesk AEO - Direct Claude Scorer
 *
 * @category  RequestDesk
 * @package   RequestDesk_Aeo
 */

declare(strict_types=1);

namespace RequestDesk\Aeo\Model\Scorer;

use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;
use RequestDesk\Aeo\Api\ScorerInterface;
use RequestDesk\Aeo\Api\Data\ScoreResultInterface;
use RequestDesk\Aeo\Api\Data\ScoreResultInterfaceFactory;
use RequestDesk\Aeo\Exception\ScoringException;
use RequestDesk\Aeo\Helper\Config;
use RequestDesk\Aeo\Model\Config\Source\Backend;
use RequestDesk\Aeo\Model\Score\ProductContent;

/**
 * Scores a product page by calling the Anthropic Messages API directly with the
 * store's own API key. Defaults to the cheapest current model (Haiku 4.5).
 * Returns the same normalized five-category result the heuristic scorer does.
 */
class ClaudeScorer implements ScorerInterface
{
    private const API_URL = 'https://api.anthropic.com/v1/messages';
    private const API_VERSION = '2023-06-01';
    private const MAX_TOKENS = 1024;
    private const TIMEOUT = 30;

    private const CATEGORY_KEYS = [
        ScoreResultInterface::QA_PAIRS,
        ScoreResultInterface::PRODUCT_SCHEMA,
        ScoreResultInterface::CITATION_POTENTIAL,
        ScoreResultInterface::FRESHNESS,
        ScoreResultInterface::CONTENT_ANALYSIS,
    ];

    /**
     * @param Config $config
     * @param Curl $curl
     * @param Json $json
     * @param ScoreResultInterfaceFactory $resultFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Config $config,
        private readonly Curl $curl,
        private readonly Json $json,
        private readonly ScoreResultInterfaceFactory $resultFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return Backend::CLAUDE;
    }

    /**
     * @inheritdoc
     */
    public function score(ProductContent $content): ScoreResultInterface
    {
        $apiKey = $this->config->getAnthropicApiKey();
        if ($apiKey === '') {
            throw new ScoringException(
                __('The Claude backend needs an Anthropic API key. Set it under Stores > Configuration > RequestDesk > AEO Scoring.')
            );
        }

        $payload = [
            'model' => $this->config->getClaudeModel(),
            'max_tokens' => self::MAX_TOKENS,
            'messages' => [
                ['role' => 'user', 'content' => $this->buildPrompt($content)],
            ],
        ];

        try {
            $this->curl->setHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => self::API_VERSION,
                'content-type' => 'application/json',
            ]);
            $this->curl->setTimeout(self::TIMEOUT);
            $this->curl->post(self::API_URL, $this->json->serialize($payload));
        } catch (\Throwable $e) {
            throw new ScoringException(__('Claude request failed: %1', $e->getMessage()), $e);
        }

        $status = $this->curl->getStatus();
        $body = (string) $this->curl->getBody();
        if ($status < 200 || $status >= 300) {
            $this->logger->error('RequestDesk AEO: Claude API error', ['status' => $status, 'body' => $body]);
            throw new ScoringException(__('Claude API returned HTTP %1.', $status));
        }

        return $this->parseResponse($body);
    }

    /**
     * Build the scoring prompt.
     *
     * @param ProductContent $content
     * @return string
     */
    private function buildPrompt(ProductContent $content): string
    {
        $specs = '';
        foreach ($content->getAttributes() as $label => $value) {
            $specs .= "- {$label}: {$value}\n";
        }
        $specs = $specs !== '' ? $specs : "(none)\n";

        $categoryList = implode(', ', self::CATEGORY_KEYS);

        return <<<PROMPT
You are scoring a Magento product page for Answer Engine Optimization (AEO):
how ready it is to be cited by AI answer engines and to win featured snippets.

Score the page 0-100 across exactly these five categories (each 0-100):
{$categoryList}
- qa_pairs: presence of question-and-answer content
- product_schema: readiness to emit rich FAQ and Product structured data
- citation_potential: concrete, citable facts (numbers, dimensions, ratings)
- freshness: how current and maintained the copy reads
- content_analysis: depth, structure, headings, and length

Return ONLY a JSON object, no prose, in exactly this shape:
{
  "overall_score": <int 0-100>,
  "categories": {
    "qa_pairs": {"score": <int 0-100>, "summary": "<short>"},
    "product_schema": {"score": <int 0-100>, "summary": "<short>"},
    "citation_potential": {"score": <int 0-100>, "summary": "<short>"},
    "freshness": {"score": <int 0-100>, "summary": "<short>"},
    "content_analysis": {"score": <int 0-100>, "summary": "<short>"}
  },
  "suggestions": ["<action>", "..."]
}

PRODUCT NAME: {$content->getName()}
SKU: {$content->getSku()}

SPEC ATTRIBUTES:
{$specs}
DESCRIPTION (tags stripped):
{$content->getPlainText()}
PROMPT;
    }

    /**
     * Parse the Anthropic response body into a normalized result.
     *
     * @param string $body
     * @return ScoreResultInterface
     * @throws ScoringException
     */
    private function parseResponse(string $body): ScoreResultInterface
    {
        try {
            $decoded = $this->json->unserialize($body);
        } catch (\Throwable $e) {
            throw new ScoringException(__('Could not read the Claude response envelope.'), $e);
        }

        $text = $decoded['content'][0]['text'] ?? '';
        if ($text === '' || !preg_match('/\{.*\}/s', $text, $m)) {
            throw new ScoringException(__('Claude did not return a scorable JSON object.'));
        }

        try {
            $data = $this->json->unserialize($m[0]);
        } catch (\Throwable $e) {
            throw new ScoringException(__('Claude returned malformed JSON.'), $e);
        }

        $categories = [];
        foreach (self::CATEGORY_KEYS as $key) {
            $catScore = (int) ($data['categories'][$key]['score'] ?? 0);
            $categories[$key] = [
                'score' => max(0, min(100, $catScore)),
                'summary' => (string) ($data['categories'][$key]['summary'] ?? ''),
            ];
        }

        $overall = isset($data['overall_score'])
            ? (int) $data['overall_score']
            : (int) round(array_sum(array_column($categories, 'score')) / count($categories));

        $suggestions = [];
        foreach ((array) ($data['suggestions'] ?? []) as $suggestion) {
            if (is_string($suggestion) && $suggestion !== '') {
                $suggestions[] = $suggestion;
            }
        }

        /** @var ScoreResultInterface $result */
        $result = $this->resultFactory->create();
        $result->setBackend($this->getCode())
            ->setScore(max(0, min(100, $overall)))
            ->setCategories($categories)
            ->setSuggestions($suggestions);

        return $result;
    }
}
