<?php

declare(strict_types=1);

namespace TypeId\Tests;

use PHPUnit\Framework\TestCase;
use TypeId\Base32;
use TypeId\Exception\InvalidSuffixException;

final class Base32Test extends TestCase
{
    public function testEncodeAllZeros(): void
    {
        $bytes = str_repeat("\x00", 16);
        $this->assertSame('00000000000000000000000000', Base32::encode($bytes));
    }

    public function testEncodeAllOnes(): void
    {
        $bytes = str_repeat("\xFF", 16);
        $this->assertSame('7zzzzzzzzzzzzzzzzzzzzzzzzz', Base32::encode($bytes));
    }

    public function testEncodeOne(): void
    {
        $bytes = str_repeat("\x00", 15) . "\x01";
        $this->assertSame('00000000000000000000000001', Base32::encode($bytes));
    }

    public function testEncodeTen(): void
    {
        $bytes = str_repeat("\x00", 15) . "\x0A";
        $this->assertSame('0000000000000000000000000a', Base32::encode($bytes));
    }

    public function testEncodeSixteen(): void
    {
        $bytes = str_repeat("\x00", 15) . "\x10";
        $this->assertSame('0000000000000000000000000g', Base32::encode($bytes));
    }

    public function testEncodeThirtyTwo(): void
    {
        $bytes = str_repeat("\x00", 15) . "\x20";
        $this->assertSame('00000000000000000000000010', Base32::encode($bytes));
    }

    public function testRoundTrip(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $bytes = random_bytes(16);
            $encoded = Base32::encode($bytes);
            $decoded = Base32::decode($encoded);
            $this->assertSame($bytes, $decoded, "Round-trip failed for bytes: " . bin2hex($bytes));
        }
    }

    public function testDecodeInvalidLength(): void
    {
        $this->expectException(InvalidSuffixException::class);
        Base32::decode('0000000000000000000000000'); // 25 chars
    }

    public function testDecodeInvalidCharacter(): void
    {
        $this->expectException(InvalidSuffixException::class);
        Base32::decode('0000000000000000000000000i'); // 'i' not in alphabet
    }

    public function testDecodeOverflow(): void
    {
        $this->expectException(InvalidSuffixException::class);
        Base32::decode('8zzzzzzzzzzzzzzzzzzzzzzzzz'); // first char > 7
    }

    public function testEncodeInvalidLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Base32::encode('too short');
    }
}
