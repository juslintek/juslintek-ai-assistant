<?php declare(strict_types=1);

namespace Juslintek\AIAssistant\Provider;

defined('ABSPATH') || exit;

use Juslintek\AIAssistant\Contracts\ModelProviderInterface;

/**
 * OpenAI-compatible HTTP provider for user-configured BYOM endpoints
 * (OpenAI, Groq, Cerebras, Together AI, OpenRouter, Ollama, LM Studio, vLLM).
 */
final class OpenAICompatible implements ModelProviderInterface {

    private string $endpoint;
    private string $apiKey;
    private string $model;

    public function __construct(?string $endpoint = null, ?string $apiKey = null, ?string $model = null) {
        $this->endpoint = $endpoint ?? (string) get_option('juslintek_ai_endpoint', 'http://localhost:11434/v1');
        $this->apiKey   = $apiKey ?? (string) get_option('juslintek_ai_api_key', '');
        $this->model    = $model ?? (string) get_option('juslintek_ai_model', 'gpt-4o-mini');
    }

    public function name(): string {
        return 'openai-compatible';
    }

    public function isAvailable(): bool {
        return '' !== trim($this->endpoint);
    }

    public function complete(string $prompt, array $options = []): string {
        $base = esc_url_raw(rtrim($this->endpoint, '/'), ['http', 'https']);
        if ('' === $base) {
            return 'Error: Invalid AI provider endpoint URL.';
        }

        $url = esc_url_raw($base . '/chat/completions', ['http', 'https']);
        if ('' === $url) {
            return 'Error: Invalid AI provider endpoint URL.';
        }

        $body = wp_json_encode([
            'model'      => $options['model'] ?? $this->model,
            'messages'   => [['role' => 'user', 'content' => $prompt]],
            'max_tokens' => $options['max_tokens'] ?? 1024,
        ]);

        $headers = ['Content-Type: application/json'];
        if ('' !== $this->apiKey) {
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        }

        $response = wp_safe_remote_post($url, [
            'headers' => $this->wpHeaders($headers),
            'body'    => $body,
            'timeout' => $options['timeout'] ?? 30,
        ]);

        if (is_wp_error($response)) {
            return 'Error: ' . $response->get_error_message();
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);
        return $data['choices'][0]['message']['content'] ?? 'No response';
    }

    public function stream(string $prompt, array $options = []): \Generator {
        // Streaming requires SSE — yield complete response for now.
        yield $this->complete($prompt, $options);
    }

    private function wpHeaders(array $raw): array {
        $h = [];
        foreach ($raw as $line) {
            $parts = explode(': ', (string) $line, 2);
            if (2 === count($parts)) {
                $h[$parts[0]] = $parts[1];
            }
        }
        return $h;
    }
}
