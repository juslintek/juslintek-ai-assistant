<?php declare(strict_types=1);

namespace Juslintek\AIAssistant\CLI;

defined('ABSPATH') || exit;

use Juslintek\AIAssistant\KeyVault;
use Juslintek\AIAssistant\ModelRouter;

final class AICommand {

    /**
     * Show AI configuration and provider status.
     *
     * @when after_wp_load
     */
    public function status($args, $assoc_args): void {
        unset($args, $assoc_args);
        $provider = ModelRouter::resolve();
        \WP_CLI::log('=== Juslintek AI Assistant Status ===');
        \WP_CLI::log('Active provider: ' . $provider->name());
        \WP_CLI::log('Available: ' . ($provider->isAvailable() ? 'yes' : 'no'));
    }

    /**
     * Send a prompt to the AI model.
     *
     * <prompt> : The prompt.
     * @when after_wp_load
     */
    public function ask($args, $assoc_args): void {
        unset($assoc_args);
        if (empty($args[0])) {
            \WP_CLI::error('Usage: wp juslintek-ai ask <prompt>');
        }
        $provider = ModelRouter::resolve();
        if (!$provider->isAvailable()) {
            \WP_CLI::error('No AI provider. Run: wp juslintek-ai free-guide');
        }
        \WP_CLI::log($provider->complete((string) $args[0], ['max_tokens' => 1024]));
    }

    /**
     * Configure the primary AI provider.
     *
     * [--endpoint=<url>] [--model=<model>] [--api-key=<key>]
     * @when after_wp_load
     */
    public function configure($args, $assoc_args): void {
        unset($args);
        if (isset($assoc_args['endpoint'])) {
            $endpoint = esc_url_raw((string) $assoc_args['endpoint'], ['http', 'https']);
            if ('' === $endpoint) {
                \WP_CLI::error('Invalid endpoint URL.');
            }
            update_option('juslintek_ai_endpoint', $endpoint);
        }
        if (isset($assoc_args['model'])) {
            update_option('juslintek_ai_model', sanitize_text_field((string) $assoc_args['model']));
        }
        if (isset($assoc_args['api-key'])) {
            update_option('juslintek_ai_api_key', sanitize_text_field((string) $assoc_args['api-key']));
        }
        \WP_CLI::success('AI provider configured.');
    }

    /**
     * Generate a blog post from a topic.
     *
     * <topic> : Topic.
     * [--publish] : Publish immediately.
     * @subcommand generate-post
     * @when after_wp_load
     */
    public function generate_post($args, $assoc_args): void {
        if (empty($args[0])) {
            \WP_CLI::error('Usage: wp juslintek-ai generate-post <topic> [--publish]');
        }
        $topic    = sanitize_text_field((string) $args[0]);
        $provider = ModelRouter::resolve();
        if (!$provider->isAvailable()) {
            \WP_CLI::error('No AI provider available.');
        }
        $content = $provider->complete("Write a WordPress blog post about: {$topic}. Use Gutenberg block format.", ['max_tokens' => 2048]);
        $status  = isset($assoc_args['publish']) ? 'publish' : 'draft';
        $id      = wp_insert_post(['post_title' => $topic, 'post_content' => $content, 'post_status' => $status]);
        \WP_CLI::success("Post #{$id} created ({$status}).");
    }

    /**
     * Show available AI providers.
     *
     * @when after_wp_load
     */
    public function providers($args, $assoc_args): void {
        unset($args, $assoc_args);
        $providers = ModelRouter::providers();
        foreach ($providers as $name => $info) {
            $icon = ($info['status'] === 'configured' || $info['status'] === 'key stored') ? '✓' : '○';
            \WP_CLI::log("{$icon} {$name}: {$info['model']} [{$info['status']}]");
            if (isset($info['signup'])) {
                \WP_CLI::log("    {$info['signup']}");
            }
        }
    }

    /**
     * Show supported provider setup guide.
     *
     * @subcommand free-guide
     * @when after_wp_load
     */
    public function free_guide($args, $assoc_args): void {
        unset($args, $assoc_args);
        \WP_CLI::log(ModelRouter::freeProviderGuide());
    }

    /**
     * Manage encrypted API keys.
     *
     * <action> : set, list, delete, export.
     * [<name>] : Key name.
     * [<value>] : Key value (for set).
     * @when after_wp_load
     */
    public function key($args, $assoc_args): void {
        unset($assoc_args);
        $action = $args[0] ?? 'list';
        if ($action === 'set') {
            if (empty($args[1]) || empty($args[2])) {
                \WP_CLI::error('Usage: key set <name> <value>');
            }
            $name = sanitize_key((string) $args[1]);
            KeyVault::set($name, (string) $args[2]);
            \WP_CLI::success("Key '{$name}' stored (encrypted).");
        } elseif ($action === 'list') {
            $keys = KeyVault::list();
            if (empty($keys)) {
                \WP_CLI::log('No keys. Run: wp juslintek-ai free-guide');
                return;
            }
            foreach ($keys as $name => $masked) {
                \WP_CLI::log("  {$name}: {$masked}");
            }
        } elseif ($action === 'delete') {
            KeyVault::delete(sanitize_key((string) ($args[1] ?? '')));
            \WP_CLI::success('Deleted.');
        } elseif ($action === 'export') {
            \WP_CLI::log(KeyVault::export());
        }
    }

    /**
     * Show MCP server connection info.
     *
     * @subcommand mcp-info
     * @when after_wp_load
     */
    public function mcp_info($args, $assoc_args): void {
        unset($args, $assoc_args);
        $key = get_option('juslintek_ai_mcp_key', '');
        if (!$key) {
            $key = wp_generate_password(32, false);
            update_option('juslintek_ai_mcp_key', $key);
        }
        \WP_CLI::log('=== MCP Server ===');
        \WP_CLI::log('Tools: ' . rest_url('juslintek-ai/v1/mcp/tools'));
        \WP_CLI::log('Execute: ' . rest_url('juslintek-ai/v1/mcp/execute'));
        \WP_CLI::log("API Key: {$key}");
        \WP_CLI::log("\nHeader: Authorization: Bearer {$key}");
    }
}
