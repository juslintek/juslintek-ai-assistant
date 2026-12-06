<?php
/**
 * Uninstall Juslintek AI Assistant.
 *
 * Removes all plugin options and transients (including legacy pre-rename keys)
 * cleanly on both SQLite and MariaDB/MySQL.
 */

defined('WP_UNINSTALL_PLUGIN') || exit;
defined('ABSPATH') || exit;

global $wpdb;

// Escape LIKE metacharacters using standard ANSI ESCAPE '!' so SQLite and MariaDB behave identically.
$juslintek_ai_like = static fn(string $prefix): string => str_replace(['!', '_', '%'], ['!!', '!_', '!%'], $prefix) . '%';

foreach (['juslintek_ai_', 'gratis_ai_'] as $juslintek_ai_prefix) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s ESCAPE '!' OR option_name LIKE %s ESCAPE '!' OR option_name LIKE %s ESCAPE '!'",
            $juslintek_ai_like($juslintek_ai_prefix),
            $juslintek_ai_like('_transient_' . $juslintek_ai_prefix),
            $juslintek_ai_like('_transient_timeout_' . $juslintek_ai_prefix)
        )
    );
}
