<?php

declare(strict_types=1);

namespace TypeId\Tests;

use PHPUnit\Framework\TestCase;
use TypeId\Base32;

/**
 * Validate Base32 codec against externally trusted reference values.
 *
 * TypeID uses a Crockford-like base32 alphabet: 0123456789abcdefghjkmnpqrstvwxyz
 * These tests verify encoding/decoding against independently calculated values.
 */
final class Base32ExternalTest extends TestCase
{
    /**
     * Verify encoding of known byte patterns whose base32 output
     * can be independently calculated by hand or via reference tools.
     */
    public function testKnownBytePatterns(): void
    {
        // All zeros: 128 zero bits -> 26 zero chars
        $this->assertSame(
            '00000000000000000000000000',
            Base32::encode(str_repeat("\x00", 16))
        );

        // All ones: 128 bits all set -> max value (7 + 25 z's)
        $this->assertSame(
            '7zzzzzzzzzzzzzzzzzzzzzzzzz',
            Base32::encode(str_repeat("\xFF", 16))
        );

        // Single byte value 1 in last position
        $this->assertSame(
            '00000000000000000000000001',
            Base32::encode(str_repeat("\x00", 15) . "\x01")
        );

        // Value 255 in last byte: 0xFF = 0b11111111
        // Last 2 chars encode last byte: bits split as 3+5
        // Upper 3 bits of 0xFF = 7, lower 5 bits = 31 (z)
        $this->assertSame(
            '0000000000000000000000007z',
            Base32::encode(str_repeat("\x00", 15) . "\xFF")
        );

        // Value 256 = 0x0100 in last two bytes
        $this->assertSame(
            '00000000000000000000000080',
            Base32::encode(str_repeat("\x00", 14) . "\x01\x00")
        );
    }

    /**
     * Verify the alphabet mapping is correct by encoding single-value patterns.
     * Each test puts a specific 5-bit value in the lowest position.
     */
    public function testAlphabetMappingViaEncoding(): void
    {
        $alphabet = '0123456789abcdefghjkmnpqrstvwxyz';

        for ($i = 0; $i < 32; $i++) {
            $bytes = str_repeat("\x00", 15) . chr($i);
            $encoded = Base32::encode($bytes);
            $lastChar = $encoded[25];

            $this->assertSame(
                $alphabet[$i],
                $lastChar,
                "Value {$i} should encode to '{$alphabet[$i]}' but got '{$lastChar}'"
            );
        }
    }

    /**
     * Verify that Crockford-ambiguous chars (i, l, o, u) are NOT in our alphabet
     * and ARE rejected during decoding.
     */
    public function testAmbiguousCharsRejected(): void
    {
        $ambiguous = ['i', 'l', 'o', 'u', 'I', 'L', 'O', 'U'];

        foreach ($ambiguous as $char) {
            $input = str_repeat('0', 25) . $char;
            try {
                Base32::decode($input);
                $this->fail("Should have rejected ambiguous char '{$char}'");
            } catch (\Throwable $e) {
                $this->assertStringContainsString('invalid character', $e->getMessage());
            }
        }
    }

    /**
     * Verify bit-level correctness by encoding a known UUID and checking
     * the result matches a hand-calculated value.
     *
     * UUID: 01890a5d-ac96-774b-bcce-b302099a8057
     * Bytes: 01 89 0a 5d ac 96 77 4b bc ce b3 02 09 9a 80 57
     *
     * This is the "valid-uuidv7" test case from the TypeID spec.
     */
    public function testKnownUuidEncoding(): void
    {
        $bytes = hex2bin('01890a5dac96774bbcceb302099a8057');
        $encoded = Base32::encode($bytes);

        $this->assertSame('01h455vb4pex5vsknk084sn02q', $encoded);
    }

    /**
     * Verify decode->encode round trip preserves all 128 bits exactly.
     * Tests with random data to catch any bit-shifting errors.
     */
    public function testBitPreservation(): void
    {
        // Test 1000 random values
        for ($i = 0; $i < 1000; $i++) {
            $original = random_bytes(16);
            $encoded = Base32::encode($original);
            $decoded = Base32::decode($encoded);

            $this->assertSame(
                bin2hex($original),
                bin2hex($decoded),
                "Bit preservation failed on iteration {$i}: " . bin2hex($original)
            );
        }
    }

    /**
     * Verify that encoding preserves sort order.
     * If bytes_a < bytes_b lexicographically, then encode(a) < encode(b).
     */
    public function testSortOrderPreserved(): void
    {
        $values = [];
        for ($i = 0; $i < 100; $i++) {
            $values[] = random_bytes(16);
        }
        sort($values); // Sort by raw bytes

        $encoded = array_map(fn($b) => Base32::encode($b), $values);

        for ($i = 1; $i < count($encoded); $i++) {
            $this->assertLessThanOrEqual(
                0,
                strcmp($encoded[$i - 1], $encoded[$i]),
                "Sort order not preserved: {$encoded[$i-1]} should be <= {$encoded[$i]}"
            );
        }
    }

    /**
     * Verify output length is always exactly 26 characters.
     */
    public function testOutputLengthAlways26(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $encoded = Base32::encode(random_bytes(16));
            $this->assertSame(26, strlen($encoded));
        }
    }

    /**
     * Verify output only contains valid alphabet characters.
     */
    public function testOutputOnlyContainsValidChars(): void
    {
        $validChars = '0123456789abcdefghjkmnpqrstvwxyz';

        for ($i = 0; $i < 100; $i++) {
            $encoded = Base32::encode(random_bytes(16));
            for ($j = 0; $j < 26; $j++) {
                $this->assertNotFalse(
                    strpos($validChars, $encoded[$j]),
                    "Invalid character '{$encoded[$j]}' at position {$j} in '{$encoded}'"
                );
            }
        }
    }
}
