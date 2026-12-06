<?php declare(strict_types=1);

namespace Juslintek\AIAssistant;

defined('ABSPATH') || exit;

/**
 * Encrypted API key storage.
 * Keys are encrypted at rest using WordPress AUTH_KEY as the encryption key.
 */
final class KeyVault {

    private const OPTION = 'juslintek_ai_keys';

    public static function set(string $name, string $value): void {
        $keys        = self::all();
        $keys[$name] = self::encrypt($value);
        update_option(self::OPTION, $keys);
    }

    public static function get(string $name): string {
        $keys = self::all();
        if (!isset($keys[$name]) || !is_string($keys[$name])) {
            return '';
        }
        return self::decrypt($keys[$name]);
    }

    public static function list(): array {
        $keys = self::all();
        return array_map(static fn($v): string => '***' . substr(self::decrypt((string) $v), -4), $keys);
    }

    public static function delete(string $name): void {
        $keys = self::all();
        unset($keys[$name]);
        update_option(self::OPTION, $keys);
    }

    /** Export encrypted keys. */
    public static function export(): string {
        return (string) wp_json_encode(self::all(), JSON_PRETTY_PRINT);
    }

    /** Import encrypted keys. */
    public static function import(string $json): int {
        $keys = json_decode($json, true);
        if (!is_array($keys)) {
            return 0;
        }
        update_option(self::OPTION, $keys);
        return count($keys);
    }

    /** @return array<string,string> */
    private static function all(): array {
        $keys = get_option(self::OPTION, []);
        return is_array($keys) ? $keys : [];
    }

    private static function encrypt(string $value): string {
        $key       = self::deriveKey();
        $iv        = random_bytes(16);
        $encrypted = openssl_encrypt($value, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        if (false === $encrypted) {
            return '';
        }
        // base64 encodes the binary IV+ciphertext blob for option storage, not code obfuscation.
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
        return base64_encode($iv . $encrypted);
    }

    private static function decrypt(string $value): string {
        $key = self::deriveKey();
        // base64 decodes the binary IV+ciphertext blob produced by encrypt(), not obfuscated code.
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
        $data = base64_decode($value, true);
        if (false === $data || strlen($data) < 17) {
            return '';
        }
        $iv        = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        return openssl_decrypt($encrypted, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv) ?: '';
    }

    private static function deriveKey(): string {
        $base = defined('AUTH_KEY') && '' !== AUTH_KEY ? AUTH_KEY : 'juslintek-ai-default-key-change-me';
        return hash('sha256', $base, true);
    }
}
