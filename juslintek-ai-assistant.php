<?php
/**
 * Plugin Name: Juslintek AI Assistant
 * Plugin URI: https://github.com/juslintek/juslintek-ai-assistant
 * Description: WordPress AI assistant with bring-your-own-model (BYOM) OpenAI-compatible routing, encrypted API key storage, MCP server, and WordPress Abilities API integration.
 * Version: 2.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Author: Linas Jusys
 * Author URI: https://github.com/juslintek
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: juslintek-ai-assistant
 */

defined('ABSPATH') || exit;

define('JUSLINTEK_AI_VERSION', '2.0.0');
define('JUSLINTEK_AI_FILE', __FILE__);
define('JUSLINTEK_AI_DIR', plugin_dir_path(__FILE__));
define('JUSLINTEK_AI_URL', plugin_dir_url(__FILE__));

require_once __DIR__ . '/autoload.php';

add_action('plugins_loaded', function () {
    \Juslintek\AIAssistant\AbilitiesIntegration::register();

    if (defined('WP_CLI') && WP_CLI) {
        \WP_CLI::add_command('juslintek-ai', \Juslintek\AIAssistant\CLI\AICommand::class);
    }
});

// MCP Server + content generation REST endpoints.
add_action('rest_api_init', [\Juslintek\AIAssistant\MCPServer::class, 'register']);
add_action('rest_api_init', [\Juslintek\AIAssistant\ContentGenerator::class, 'register']);

// Admin settings page + key-management actions.
add_action('admin_menu', [\Juslintek\AIAssistant\Settings::class, 'register_menu']);
add_action('admin_init', [\Juslintek\AIAssistant\Settings::class, 'register_settings']);
\Juslintek\AIAssistant\Settings::register_actions();
