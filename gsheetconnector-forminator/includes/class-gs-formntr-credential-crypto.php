<?php

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Encrypts the stored Google credentials of the Existing Method (token and API credentials).
 *
 * @since 2.0.2
 */
class GS_FORMNTR_Credential_Crypto
{
    const PREFIX = 'gsfrmnenc:v1:';

    /**
     * Encrypts a secret value using AES-256-GCM.
     *
     * A value without data is returned unchanged so callers can safely wrap a
     * blank option in this method.
     *
     * @since 2.0.2
     *
     * @param string $value Raw credential/token value.
     * @return string Encrypted string or original value.
     */
    public static function encrypt($value)
    {
        if (!is_string($value) || '' === $value) {
            return $value;
        }

        if (!function_exists('openssl_encrypt') || !function_exists('openssl_random_pseudo_bytes')) {
            return $value;
        }

        $key = hash('sha256', wp_salt('auth'), true);
        $iv  = openssl_random_pseudo_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt($value, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

        if (false === $ciphertext) {
            return $value;
        }

        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- makes the binary ciphertext safe to store in an option.
        return self::PREFIX . base64_encode($iv . $tag . $ciphertext);
    }

    /**
     * Decrypts a value encrypted by encrypt().
     *
     * Plaintext saved by older versions is returned unchanged.
     *
     * @since 2.0.2
     *
     * @param mixed $value Stored option value.
     * @return mixed Decrypted value or the original value when plaintext.
     */
    public static function decrypt($value)
    {
        if (!is_string($value) || '' === $value) {
            return $value;
        }

        if (!self::is_encrypted($value)) {
            return $value;
        }

        if (!function_exists('openssl_decrypt')) {
            return '';
        }

        $payload = substr($value, strlen(self::PREFIX));
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- reverses the base64_encode() applied in encrypt().
        $decoded = base64_decode($payload, true);

        if (false === $decoded || strlen($decoded) < 28) {
            return '';
        }

        $key        = hash('sha256', wp_salt('auth'), true);
        $iv         = substr($decoded, 0, 12);
        $tag        = substr($decoded, 12, 16);
        $ciphertext = substr($decoded, 28);

        $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

        return false === $plain ? '' : $plain;
    }

    /**
     * Checks whether a stored value uses the encrypted wrapper.
     *
     * @since 2.0.2
     *
     * @param mixed $value Stored option value.
     * @return bool True when the value is encrypted.
     */
    public static function is_encrypted($value)
    {
        return is_string($value) && 0 === strpos($value, self::PREFIX);
    }
}
