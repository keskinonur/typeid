<?php

declare(strict_types=1);

namespace TypeId;

use TypeId\Exception\InvalidSuffixException;

final class Base32
{
    private const ALPHABET = '0123456789abcdefghjkmnpqrstvwxyz';

    // Decode table: maps ASCII byte value to 5-bit value (0-31), 0xFF = invalid
    private const DEC = [
        0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, // 0-15
        0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, // 16-31
        0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, // 32-47
        0x00, 0x01, 0x02, 0x03, 0x04, 0x05, 0x06, 0x07, 0x08, 0x09, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, // 48-63  '0'-'9'
        0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, // 64-79  uppercase rejected
        0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, // 80-95
        0xFF, 0x0A, 0x0B, 0x0C, 0x0D, 0x0E, 0x0F, 0x10, 0x11, 0xFF, 0x12, 0x13, 0xFF, 0x14, 0x15, 0xFF, // 96-111 'a'-'o'
        0x16, 0x17, 0x18, 0x19, 0x1A, 0xFF, 0x1B, 0x1C, 0x1D, 0x1E, 0x1F, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, // 112-127 'p'-'z'
    ];

    /**
     * Encode 16 bytes into a 26-character base32 string.
     *
     * @param string $bytes 16-byte binary string
     * @return string 26-character base32 encoded string
     */
    public static function encode(string $bytes): string
    {
        if (strlen($bytes) !== 16) {
            throw new \InvalidArgumentException('Expected 16 bytes, got ' . strlen($bytes));
        }

        $alphabet = self::ALPHABET;
        $result = str_repeat('0', 26);

        // Process high 10 bytes -> 16 base32 characters
        // We split into two 64-bit integers to avoid needing 128-bit math
        // Upper: bytes[0..4] (40 bits, with 2-bit padding = 42 bits -> 8 chars, but we need to be careful)
        // Actually, let's use the straightforward approach of processing byte groups

        // Bytes 0-4 (5 bytes = 40 bits) -> chars 0-7 (with 2-bit zero padding at top)
        // 2 zero bits + 40 bits = 42 bits, but we extract 8 chars = 40 bits
        // Wait, let me think about this more carefully.
        //
        // Total: 16 bytes = 128 bits
        // Prepend 2 zero bits = 130 bits
        // 130 / 5 = 26 chars
        //
        // We can process in groups using bit manipulation:
        // Process bytes as two groups to stay within 64-bit integers

        $b = array_values(unpack('C16', $bytes));

        // Encoding: 16 bytes -> 26 base32 chars
        // We process the 128 bits in groups, extracting 5-bit chunks

        // Char 0: top 2 zero bits + top 3 bits of byte[0]
        $result[0] = $alphabet[($b[0] >> 5) & 0x07]; // Only 3 bits (with 2 implicit zero bits)
        // Char 1: bits 2-6 of byte[0]
        $result[1] = $alphabet[$b[0] & 0x1F];
        // Char 2: top 5 bits of byte[1]
        $result[2] = $alphabet[($b[1] >> 3) & 0x1F];
        // Char 3: bottom 3 bits of byte[1] + top 2 bits of byte[2]
        $result[3] = $alphabet[(($b[1] & 0x07) << 2) | (($b[2] >> 6) & 0x03)];
        // Char 4: bits 1-5 of byte[2]
        $result[4] = $alphabet[($b[2] >> 1) & 0x1F];
        // Char 5: bottom 1 bit of byte[2] + top 4 bits of byte[3]
        $result[5] = $alphabet[(($b[2] & 0x01) << 4) | (($b[3] >> 4) & 0x0F)];
        // Char 6: bottom 4 bits of byte[3] + top 1 bit of byte[4]
        $result[6] = $alphabet[(($b[3] & 0x0F) << 1) | (($b[4] >> 7) & 0x01)];
        // Char 7: bits 2-6 of byte[4]
        $result[7] = $alphabet[($b[4] >> 2) & 0x1F];
        // Char 8: bottom 2 bits of byte[4] + top 3 bits of byte[5]
        $result[8] = $alphabet[(($b[4] & 0x03) << 3) | (($b[5] >> 5) & 0x07)];
        // Char 9: bottom 5 bits of byte[5]
        $result[9] = $alphabet[$b[5] & 0x1F];
        // Char 10: top 5 bits of byte[6]
        $result[10] = $alphabet[($b[6] >> 3) & 0x1F];
        // Char 11: bottom 3 bits of byte[6] + top 2 bits of byte[7]
        $result[11] = $alphabet[(($b[6] & 0x07) << 2) | (($b[7] >> 6) & 0x03)];
        // Char 12: bits 1-5 of byte[7]
        $result[12] = $alphabet[($b[7] >> 1) & 0x1F];
        // Char 13: bottom 1 bit of byte[7] + top 4 bits of byte[8]
        $result[13] = $alphabet[(($b[7] & 0x01) << 4) | (($b[8] >> 4) & 0x0F)];
        // Char 14: bottom 4 bits of byte[8] + top 1 bit of byte[9]
        $result[14] = $alphabet[(($b[8] & 0x0F) << 1) | (($b[9] >> 7) & 0x01)];
        // Char 15: bits 2-6 of byte[9]
        $result[15] = $alphabet[($b[9] >> 2) & 0x1F];
        // Char 16: bottom 2 bits of byte[9] + top 3 bits of byte[10]
        $result[16] = $alphabet[(($b[9] & 0x03) << 3) | (($b[10] >> 5) & 0x07)];
        // Char 17: bottom 5 bits of byte[10]
        $result[17] = $alphabet[$b[10] & 0x1F];
        // Char 18: top 5 bits of byte[11]
        $result[18] = $alphabet[($b[11] >> 3) & 0x1F];
        // Char 19: bottom 3 bits of byte[11] + top 2 bits of byte[12]
        $result[19] = $alphabet[(($b[11] & 0x07) << 2) | (($b[12] >> 6) & 0x03)];
        // Char 20: bits 1-5 of byte[12]
        $result[20] = $alphabet[($b[12] >> 1) & 0x1F];
        // Char 21: bottom 1 bit of byte[12] + top 4 bits of byte[13]
        $result[21] = $alphabet[(($b[12] & 0x01) << 4) | (($b[13] >> 4) & 0x0F)];
        // Char 22: bottom 4 bits of byte[13] + top 1 bit of byte[14]
        $result[22] = $alphabet[(($b[13] & 0x0F) << 1) | (($b[14] >> 7) & 0x01)];
        // Char 23: bits 2-6 of byte[14]
        $result[23] = $alphabet[($b[14] >> 2) & 0x1F];
        // Char 24: bottom 2 bits of byte[14] + top 3 bits of byte[15]
        $result[24] = $alphabet[(($b[14] & 0x03) << 3) | (($b[15] >> 5) & 0x07)];
        // Char 25: bottom 5 bits of byte[15]
        $result[25] = $alphabet[$b[15] & 0x1F];

        return $result;
    }

    /**
     * Decode a 26-character base32 string into 16 bytes.
     *
     * @param string $encoded 26-character base32 encoded string
     * @return string 16-byte binary string
     * @throws InvalidSuffixException
     */
    public static function decode(string $encoded): string
    {
        if (strlen($encoded) !== 26) {
            throw InvalidSuffixException::create($encoded, 'suffix must be exactly 26 characters');
        }

        // Validate all characters and decode to 5-bit values
        $v = [];
        for ($i = 0; $i < 26; $i++) {
            $ord = ord($encoded[$i]);
            if ($ord >= 128 || self::DEC[$ord] === 0xFF) {
                throw InvalidSuffixException::create($encoded, sprintf(
                    'invalid character "%s" at position %d',
                    $encoded[$i],
                    $i
                ));
            }
            $v[$i] = self::DEC[$ord];
        }

        // Check overflow: first character must be <= 7
        if ($v[0] > 7) {
            throw InvalidSuffixException::create($encoded, 'suffix exceeds 128-bit maximum (first character must be 0-7)');
        }

        // Reconstruct 16 bytes from 26 x 5-bit values
        // Reverse of the encoding process
        $bytes = str_repeat("\x00", 16);

        $bytes[0] = chr((($v[0] << 5) | $v[1]) & 0xFF);
        $bytes[1] = chr((($v[2] << 3) | ($v[3] >> 2)) & 0xFF);
        $bytes[2] = chr((($v[3] << 6) | ($v[4] << 1) | ($v[5] >> 4)) & 0xFF);
        $bytes[3] = chr((($v[5] << 4) | ($v[6] >> 1)) & 0xFF);
        $bytes[4] = chr((($v[6] << 7) | ($v[7] << 2) | ($v[8] >> 3)) & 0xFF);
        $bytes[5] = chr((($v[8] << 5) | $v[9]) & 0xFF);
        $bytes[6] = chr((($v[10] << 3) | ($v[11] >> 2)) & 0xFF);
        $bytes[7] = chr((($v[11] << 6) | ($v[12] << 1) | ($v[13] >> 4)) & 0xFF);
        $bytes[8] = chr((($v[13] << 4) | ($v[14] >> 1)) & 0xFF);
        $bytes[9] = chr((($v[14] << 7) | ($v[15] << 2) | ($v[16] >> 3)) & 0xFF);
        $bytes[10] = chr((($v[16] << 5) | $v[17]) & 0xFF);
        $bytes[11] = chr((($v[18] << 3) | ($v[19] >> 2)) & 0xFF);
        $bytes[12] = chr((($v[19] << 6) | ($v[20] << 1) | ($v[21] >> 4)) & 0xFF);
        $bytes[13] = chr((($v[21] << 4) | ($v[22] >> 1)) & 0xFF);
        $bytes[14] = chr((($v[22] << 7) | ($v[23] << 2) | ($v[24] >> 3)) & 0xFF);
        $bytes[15] = chr((($v[24] << 5) | $v[25]) & 0xFF);

        return $bytes;
    }
}
