<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Generates unguessable ticket codes and HMAC-signed QR payloads.
 *
 * Payload format: MCC1-<CODE>-<SIG>
 *  - CODE: 10 chars Crockford base32 (50 bits of entropy)
 *  - SIG : first 10 chars of base32(HMAC-SHA256(CODE, app key))
 *
 * A gate can reject forged/typo'd codes before touching the database, and
 * the code alone (printed under the QR) can still be keyed in manually.
 */
final class TicketToken
{
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    private const PREFIX = 'MCC1';

    private const CODE_LENGTH = 10;

    private const SIG_LENGTH = 10;

    public static function generateCode(): string
    {
        return self::encode(random_bytes(8), self::CODE_LENGTH);
    }

    public static function payload(string $code): string
    {
        return self::PREFIX.'-'.$code.'-'.self::signature($code);
    }

    /**
     * Extract and verify a code from a scanned value (raw payload, verify URL, or bare code + sig).
     * Returns the code when the signature is valid, null otherwise.
     */
    public static function verify(string $scanned): ?string
    {
        $value = strtoupper(trim($scanned));

        // Accept full verification URLs: https://host/v/MCC1-XXXX-YYYY
        if (str_contains($value, '/')) {
            $value = (string) last(explode('/', rtrim($value, '/')));
        }

        if (! preg_match('/^'.self::PREFIX.'-([0-9A-Z]{'.self::CODE_LENGTH.'})-([0-9A-Z]{'.self::SIG_LENGTH.'})$/', $value, $m)) {
            return null;
        }

        return hash_equals(self::signature($m[1]), $m[2]) ? $m[1] : null;
    }

    private static function signature(string $code): string
    {
        return self::encode(hash_hmac('sha256', 'ticket:'.$code, self::key(), true), self::SIG_LENGTH);
    }

    private static function key(): string
    {
        $key = (string) config('app.key');
        if ($key === '') {
            throw new RuntimeException('APP_KEY must be set to sign tickets.');
        }

        return str_starts_with($key, 'base64:') ? (string) base64_decode(substr($key, 7), true) : $key;
    }

    private static function encode(string $bytes, int $length): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= self::ALPHABET[bindec(substr($bits, $i * 5, 5))];
        }

        return $out;
    }
}
