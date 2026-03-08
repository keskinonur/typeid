<?php

declare(strict_types=1);

namespace TypeId\Tests;

use PHPUnit\Framework\TestCase;
use TypeId\UuidV7;

final class UuidV7Test extends TestCase
{
    public function testGenerateReturns16Bytes(): void
    {
        $bytes = UuidV7::generate();
        $this->assertSame(16, strlen($bytes));
    }

    public function testGenerateHasCorrectVersion(): void
    {
        $bytes = UuidV7::generate();
        // Version 7: bits 48-51 = 0111 -> byte[6] high nibble = 0x7
        $version = (ord($bytes[6]) >> 4) & 0x0F;
        $this->assertSame(7, $version);
    }

    public function testGenerateHasCorrectVariant(): void
    {
        $bytes = UuidV7::generate();
        // Variant: bits 64-65 = 10 -> byte[8] top 2 bits = 10
        $variant = (ord($bytes[8]) >> 6) & 0x03;
        $this->assertSame(0x02, $variant);
    }

    public function testGenerateTimestampIsReasonable(): void
    {
        $before = (int) (microtime(true) * 1000);
        $bytes = UuidV7::generate();
        $after = (int) (microtime(true) * 1000);

        // Extract 48-bit timestamp from bytes 0-5
        $values = unpack('nhi/Nlo', $bytes);
        $timestamp = ($values['hi'] << 32) | $values['lo'];

        $this->assertGreaterThanOrEqual($before, $timestamp);
        $this->assertLessThanOrEqual($after, $timestamp);
    }

    public function testToHexFormat(): void
    {
        $bytes = hex2bin('0189' . '0a5d' . 'ac96' . '774b' . 'bcce' . 'b302099a8057');
        $hex = UuidV7::toHex($bytes);
        $this->assertSame('01890a5d-ac96-774b-bcce-b302099a8057', $hex);
    }

    public function testFromHexRoundTrip(): void
    {
        $hex = '01890a5d-ac96-774b-bcce-b302099a8057';
        $bytes = UuidV7::fromHex($hex);
        $this->assertSame($hex, UuidV7::toHex($bytes));
    }

    public function testFromHexInvalidFormat(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        UuidV7::fromHex('not-a-uuid');
    }
}
