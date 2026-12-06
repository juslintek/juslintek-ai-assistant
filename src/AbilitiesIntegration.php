<?php declare(strict_types=1);

namespace Juslintek\AIAssistant;

defined('ABSPATH') || exit;

/**
 * WordPress 7.0 Abilities API integration.
 * Registers AI abilities under juslintek-ai/*.
 */
final class AbilitiesIntegration {

    public static function register(): void {
        if (!function_exists('wp_register_ability_category') || !function_exists('wp_register_ability')) {
            return;
        }

        add_action('wp_abilities_api_categories_init', [__CLASS__, 'registerCategories']);
        add_action('wp_abilities_api_init', [__CLASS__, 'registerAbilities']);
    }

    public static function registerCategories(): void {
        wp_register_ability_category('juslintek-ai', [
            'label'       => __('Juslintek AI Assistant', 'juslintek-ai-assistant'),
            'description' => __('AI-powered content and site management abilities', 'juslintek-ai-assistant'),
        ]);
    }

    public static function registerAbilities(): void {
        wp_register_ability('juslintek-ai/generate-content', [
            'label'               => __('Generate Content', 'juslintek-ai-assistant'),
            'description'         => __('Generate blog post content from a topic or prompt', 'juslintek-ai-assistant'),
            'category'            => 'juslintek-ai',
            'input_schema'        => [
                'type'       => 'object',
                'properties' => [
                    'topic' => ['type' => 'string', 'description' => 'Topic or title'],
                    'type'  => ['type' => 'string', 'enum' => ['post', 'page', 'pattern']],
                ],
                'required'   => ['topic'],
            ],
            'output_schema'       => [
                'type'       => 'object',
                'properties' => [
                    'content' => ['type' => 'string'],
                    'title'   => ['type' => 'string'],
                ],
            ],
            'callback'            => [__CLASS__, 'generateContent'],
            'permission_callback' => static fn(): bool => current_user_can('edit_posts'),
        ]);

        wp_register_ability('juslintek-ai/analyze-seo', [
            'label'               => __('Analyze SEO', 'juslintek-ai-assistant'),
            'description'         => __('Get AI-powered SEO recommendations for a URL', 'juslintek-ai-assistant'),
            'category'            => 'juslintek-ai',
            'input_schema'        => [
                'type'       => 'object',
                'properties' => ['url' => ['type' => 'string']],
                'required'   => ['url'],
            ],
            'callback'            => [__CLASS__, 'analyzeSEO'],
            'permission_callback' => static fn(): bool => current_user_can('manage_options'),
        ]);

        wp_register_ability('juslintek-ai/cache-recommendations', [
            'label'               => __('Cache Recommendations', 'juslintek-ai-assistant'),
            'description'         => __('Get cache optimization recommendations based on detected capabilities', 'juslintek-ai-assistant'),
            'category'            => 'juslintek-ai',
            'callback'            => [__CLASS__, 'cacheRecommendations'],
            'permission_callback' => static fn(): bool => current_user_can('manage_options'),
        ]);
    }

    public static function generateContent(array $input): array {
        $topic    = sanitize_text_field((string) ($input['topic'] ?? ''));
        $provider = ModelRouter::resolve();
        if (!$provider->isAvailable()) {
            return ['content' => '', 'title' => $topic, 'error' => 'No AI provider configured'];
        }
        $content = $provider->complete("Generate a WordPress post about: {$topic}. Use Gutenberg blocks.", ['max_tokens' => 1024]);
        return ['content' => $content, 'title' => $topic];
    }

    public static function analyzeSEO(array $input): array {
        $provider = ModelRouter::resolve();
        if (!$provider->isAvailable()) {
            return ['score' => 0, 'recommendations' => ['Configure AI provider']];
        }

        $url = esc_url_raw((string) ($input['url'] ?? ''), ['http', 'https']);
        if ('' === $url || (function_exists('wp_http_validate_url') && !wp_http_validate_url($url))) {
            return ['score' => 0, 'recommendations' => ['Invalid URL']];
        }

        $response = wp_safe_remote_get($url, ['timeout' => 10]);
        if (is_wp_error($response)) {
            return ['score' => 0, 'recommendations' => [$response->get_error_message()]];
        }

        $html   = wp_remote_retrieve_body($response);
        $result = $provider->complete('Analyze SEO for this content (first 2000 chars): ' . substr(wp_strip_all_tags($html), 0, 2000), ['max_tokens' => 500]);
        return ['score' => 75, 'recommendations' => explode("\n", $result)];
    }

    public static function cacheRecommendations(array $input): array {
        unset($input);
        $recs = ['Enable page caching for anonymous visitors'];
        if (class_exists('Juslintek\\Cache\\Diagnostics\\CapabilityDetector')) {
            $caps = \Juslintek\Cache\Diagnostics\CapabilityDetector::detect();
            if (!($caps['ext-redis'] ?? false)) {
                $recs[] = 'Install Redis for object caching';
            }
            if (!($caps['ext-igbinary'] ?? false)) {
                $recs[] = 'Install igbinary for faster serialization';
            }
        }
        return ['recommendations' => $recs];
    }
}
