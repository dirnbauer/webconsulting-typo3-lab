<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

/** Personal billing data is only readable with the private order-history cookie. */
final class DemoBilling
{
    /** @param array<string,mixed> $input
     * @return array<string,string>|null
     */
    public static function validate(array $input): ?array
    {
        $fields = [];
        foreach (['name' => 80, 'street' => 100, 'zip' => 4, 'city' => 65, 'email' => 160] as $key => $limit) {
            $raw = $input[$key] ?? null;
            if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8') || preg_match('/[\p{Cc}\p{Zl}\p{Zp}<>]/u', $raw)
                || trim($raw) === '' || mb_strlen($raw) > $limit) {
                return null;
            }
            $fields[$key] = trim($raw);
        }
        if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)
            || !preg_match('/^[1-9][0-9]{3}$/D', $fields['zip'])) {
            return null;
        }
        return $fields;
    }

    /** @param array<string,string> $billing */
    public static function seal(array $billing, string $owner): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox(json_encode($billing, JSON_THROW_ON_ERROR), $nonce, self::key($owner)));
    }

    /** @return array<string,string> */
    public static function open(string $encoded, string $owner): array
    {
        $packed = base64_decode($encoded, true);
        if (!$packed || strlen($packed) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            return [];
        }
        $json = sodium_crypto_secretbox_open(substr($packed, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($packed, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), self::key($owner));
        return $json === false ? [] : json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    private static function key(string $owner): string
    {
        return hash_hkdf('sha256', $owner, SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'nook-demo-billing-v1');
    }
}
