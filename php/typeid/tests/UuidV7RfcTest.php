<?php

declare(strict_types=1);

namespace TypeId\Tests;

use PHPUnit\Framework\TestCase;
use TypeId\UuidV7;

/**
 * Validate UUIDv7 generator against RFC 9562 requirements.
 *
 * RFC 9562 Section 5.7 defines UUIDv7:
 * - Bits 0-47: Unix timestamp in milliseconds (big-endian)
 * - Bits 48-51: Version = 0b0111 (7)
 * - Bits 52-63: Random
 * - Bits 64-65: Variant = 0b10
 * - Bits 66-127: Random
 */
final class UuidV7RfcTest extends TestCase
{
    /**
     * RFC 9562 Section 5.7: version field (bits 48-51) MUST be 0b0111.
     */
    public function testVersionBitsAre7(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $bytes = UuidV7::generate();
            $version = (ord($bytes[6]) >> 4) & 0x0F;
            $this->assertSame(7, $version, "Version must be 7, got {$version}");
        }
    }

    /**
     * RFC 9562 Section 5.7: variant field (bits 64-65) MUST be 0b10.
     */
    public function testVariantBitsAre10(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $bytes = UuidV7::generate();
            $variant = (ord($bytes[8]) >> 6) & 0x03;
            $this->assertSame(2, $variant, "Variant must be 0b10 (2), got {$variant}");
        }
    }

    /**
     * RFC 9562: Timestamp is Unix epoch in milliseconds in bits 0-47.
     * The timestamp should be close to the current time.
     */
    public function testTimestampAccuracy(): void
    {
        $beforeMs = (int) (microtime(true) * 1000);
        $bytes = UuidV7::generate();
        $afterMs = (int) (microtime(true) * 1000);

        // Extract 48-bit timestamp from bytes 0-5
        $hi = (ord($bytes[0]) << 8) | ord($bytes[1]);
        $lo = (ord($bytes[2]) << 24) | (ord($bytes[3]) << 16) | (ord($bytes[4]) << 8) | ord($bytes[5]);
        $timestamp = ($hi << 32) | $lo;

        $this->assertGreaterThanOrEqual($beforeMs, $timestamp, 'Timestamp should be >= time before generation');
        $this->assertLessThanOrEqual($afterMs, $timestamp, 'Timestamp should be <= time after generation');
    }

    /**
     * RFC 9562: UUIDs generated close together should have monotonically
     * increasing timestamps (within same millisecond, at least non-decreasing).
     */
    public function testTimestampMonotonicity(): void
    {
        $timestamps = [];
        for ($i = 0; $i < 100; $i++) {
            $bytes = UuidV7::generate();
            $hi = (ord($bytes[0]) << 8) | ord($bytes[1]);
            $lo = (ord($bytes[2]) << 24) | (ord($bytes[3]) << 16) | (ord($bytes[4]) << 8) | ord($bytes[5]);
            $timestamps[] = ($hi << 32) | $lo;
        }

        for ($i = 1; $i < count($timestamps); $i++) {
            $this->assertGreaterThanOrEqual(
                $timestamps[$i - 1],
                $timestamps[$i],
                "Timestamp at index {$i} should be >= timestamp at index " . ($i - 1)
            );
        }
    }

    /**
     * RFC 9562: Each generated UUID MUST be unique.
     */
    public function testUniqueness(): void
    {
        $uuids = [];
        for ($i = 0; $i < 10000; $i++) {
            $uuids[] = UuidV7::generate();
        }

        $unique = array_unique($uuids);
        $this->assertCount(10000, $unique, 'All 10000 generated UUIDs must be unique');
    }

    /**
     * Verify the UUID is exactly 16 bytes (128 bits).
     */
    public function testLength(): void
    {
        $bytes = UuidV7::generate();
        $this->assertSame(16, strlen($bytes));
    }

    /**
     * Verify hex string formatting matches the 8-4-4-4-12 pattern.
     */
    public function testHexFormatPattern(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $hex = UuidV7::toHex(UuidV7::generate());
            $this->assertMatchesRegularExpression(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
                $hex,
                "UUID hex '{$hex}' doesn't match expected pattern"
            );
        }
    }

    /**
     * Verify hex parse/format round trip.
     */
    public function testHexRoundTrip(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $bytes = UuidV7::generate();
            $hex = UuidV7::toHex($bytes);
            $parsed = UuidV7::fromHex($hex);
            $this->assertSame(bin2hex($bytes), bin2hex($parsed));
        }
    }

    /**
     * Verify fromHex accepts UUIDs with and without hyphens.
     */
    public function testFromHexWithoutHyphens(): void
    {
        $hex = '01890a5d-ac96-774b-bcce-b302099a8057';
        $noHyphens = '01890a5dac96774bbcceb302099a8057';

        $a = UuidV7::fromHex($hex);
        $b = UuidV7::fromHex($noHyphens);

        $this->assertSame(bin2hex($a), bin2hex($b));
    }

    /**
     * Verify various invalid hex inputs are rejected.
     */
    public function testFromHexRejectsInvalid(): void
    {
        $invalid = [
            '',
            'not-a-uuid',
            '01890a5d-ac96-774b-bcce-b302099a805',   // too short
            '01890a5d-ac96-774b-bcce-b302099a80577',  // too long
            '01890a5d-ac96-774b-bcce-b302099a805g',   // invalid hex char
            'ZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZ',        // non-hex
        ];

        foreach ($invalid as $hex) {
            try {
                UuidV7::fromHex($hex);
                $this->fail("Should have rejected invalid hex: '{$hex}'");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('Invalid UUID', $e->getMessage());
            }
        }
    }

    /**
     * K-Sortability: UUIDs generated later should sort after earlier ones
     * when compared as raw bytes (big-endian).
     */
    public function testKSortability(): void
    {
        $prev = UuidV7::generate();

        // Sleep briefly to ensure different timestamps
        usleep(2000); // 2ms

        for ($i = 0; $i < 10; $i++) {
            usleep(1000); // 1ms between each
            $curr = UuidV7::generate();

            // Compare as binary strings (big-endian comparison)
            $this->assertGreaterThan(
                $prev,
                $curr,
                sprintf(
                    'UUID %s should sort after %s',
                    bin2hex($curr),
                    bin2hex($prev)
                )
            );

            $prev = $curr;
        }
    }
}
