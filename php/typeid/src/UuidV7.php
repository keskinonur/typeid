<?php

declare(strict_types=1);

namespace TypeId;

final class UuidV7
{
    /**
     * Generate a new UUIDv7 as a 16-byte binary string.
     */
    public static function generate(): string
    {
        // 48-bit millisecond timestamp
        $timestampMs = (int) (microtime(true) * 1000);

        // Pack 48-bit timestamp big-endian into bytes 0-5
        $bytes = pack('nN', ($timestampMs >> 32) & 0xFFFF, $timestampMs & 0xFFFFFFFF);

        // 10 random bytes for bytes 6-15
        $bytes .= random_bytes(10);

        // Set version 7: bits 48-51 = 0111
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x70);

        // Set variant: bits 64-65 = 10
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return $bytes;
    }

    /**
     * Convert 16-byte binary UUID to hyphenated hex string.
     */
    public static function toHex(string $bytes): string
    {
        if (strlen($bytes) !== 16) {
            throw new \InvalidArgumentException('Expected 16 bytes, got ' . strlen($bytes));
        }

        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }

    /**
     * Parse a hyphenated hex UUID string to 16 bytes.
     */
    public static function fromHex(string $hex): string
    {
        $stripped = str_replace('-', '', $hex);

        if (strlen($stripped) !== 32 || !ctype_xdigit($stripped)) {
            throw new \InvalidArgumentException(sprintf('Invalid UUID format: "%s"', $hex));
        }

        return hex2bin($stripped);
    }
}
