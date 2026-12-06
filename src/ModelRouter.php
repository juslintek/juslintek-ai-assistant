<?php declare(strict_types=1);

namespace Juslintek\AIAssistant;

defined('ABSPATH') || exit;

use Juslintek\AIAssistant\Provider\OpenAICompatible;

/**
 * BYOM model router: resolves the user's configured OpenAI-compatible provider
 * first, then stored provider keys in KeyVault, then a local Ollama fallback.
 *
 * Designed intentionally as a Bring-Your-Own-Model (BYOM) OpenAI-compatible
 * endpoint router (including self-hosted Ollama/LM Studio/vLLM), which is why
 * WordPress 7.0 AIProvider.DirectIntegration advisories apply when scanned.
 */
final class ModelRouter {

    /** @var array<string,array<string,string>> Supported OpenAI-compatible providers. */
    private const PROVIDERS = [
        'groq'       => [
            'endpoint' => 'https://api.groq.com/openai/v1',
            'model'    => 'llama-3.3-70b-versatile',
            'key_name' => 'groq_api_key',
            'signup'   => 'https://console.groq.com',
        ],
        'cerebras'   => [
            'endpoint' => 'https://api.cerebras.ai/v1',
            'model'    => 'llama-3.3-70b',
            'key_name' => 'cerebras_api_key',
            'signup'   => 'https://cloud.cerebras.ai',
        ],
        'together'   => [
            'endpoint' => 'https://api.together.xyz/v1',
            'model'    => 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
            'key_name' => 'together_api_key',
            'signup'   => 'https://api.together.xyz',
        ],
        'openrouter' => [
            'endpoint' => 'https://openrouter.ai/api/v1',
            'model'    => 'meta-llama/llama-3.3-70b-instruct:free',
            'key_name' => 'openrouter_api_key',
            'signup'   => 'https://openrouter.ai',
        ],
    ];

    /** Get the best available configured provider. */
    public static function resolve(): OpenAICompatible {
        $userEndpoint = (string) get_option('juslintek_ai_endpoint', '');
        $userKey      = (string) get_option('juslintek_ai_api_key', '');
        if ('' !== $userEndpoint && '' !== $userKey) {
            return new OpenAICompatible(
                $userEndpoint,
                $userKey,
                (string) get_option('juslintek_ai_model', 'gpt-4o-mini')
            );
        }

        foreach (self::PROVIDERS as $config) {
            $key = KeyVault::get($config['key_name']);
            if ('' !== $key) {
                return new OpenAICompatible($config['endpoint'], $key, $config['model']);
            }
        }

        return new OpenAICompatible('http://localhost:11434/v1', '', 'llama3');
    }

    /** Get info about available providers. */
    public static function providers(): array {
        $result = [];

        $userEndpoint = (string) get_option('juslintek_ai_endpoint', '');
        if ('' !== $userEndpoint) {
            $result['custom'] = [
                'endpoint' => $userEndpoint,
                'model'    => (string) get_option('juslintek_ai_model', ''),
                'status'   => 'configured',
            ];
        }

        foreach (self::PROVIDERS as $name => $config) {
            $key           = KeyVault::get($config['key_name']);
            $result[$name] = [
                'endpoint' => $config['endpoint'],
                'model'    => $config['model'],
                'status'   => '' !== $key ? 'key stored' : 'no key',
                'signup'   => $config['signup'],
            ];
        }

        $result['local'] = [
            'endpoint' => 'http://localhost:11434/v1',
            'model'    => 'llama3',
            'status'   => 'fallback',
        ];

        return $result;
    }

    /** Get provider key setup instructions. */
    public static function freeProviderGuide(): string {
        $guide = "Supported OpenAI-compatible AI providers:\n\n";
        foreach (self::PROVIDERS as $name => $config) {
            $guide .= "  {$name}:\n";
            $guide .= "    Dashboard: {$config['signup']}\n";
            $guide .= "    Model: {$config['model']}\n";
            $guide .= "    Store key: wp juslintek-ai key set {$config['key_name']} <your-key>\n\n";
        }
        return $guide;
    }
}
