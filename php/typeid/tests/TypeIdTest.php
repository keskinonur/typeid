<?php

declare(strict_types=1);

namespace TypeId\Tests;

use PHPUnit\Framework\TestCase;
use TypeId\Exception\InvalidPrefixException;
use TypeId\Exception\InvalidSuffixException;
use TypeId\Exception\InvalidTypeIdStringException;
use TypeId\TypeId;

final class TypeIdTest extends TestCase
{
    public function testGenerateWithPrefix(): void
    {
        $tid = TypeId::generate('user');
        $this->assertSame('user', $tid->prefix());
        $this->assertSame(26, strlen($tid->suffix()));
        $this->assertStringStartsWith('user_', $tid->toString());
    }

    public function testGenerateWithoutPrefix(): void
    {
        $tid = TypeId::generate();
        $this->assertSame('', $tid->prefix());
        $this->assertSame(26, strlen($tid->suffix()));
        $this->assertSame($tid->suffix(), $tid->toString()); // No separator
    }

    public function testGenerateWithUnderscorePrefix(): void
    {
        $tid = TypeId::generate('my_type');
        $this->assertSame('my_type', $tid->prefix());
        $this->assertStringStartsWith('my_type_', $tid->toString());
    }

    public function testGenerateInvalidPrefix(): void
    {
        $this->expectException(InvalidPrefixException::class);
        TypeId::generate('INVALID');
    }

    public function testParseWithPrefix(): void
    {
        $tid = TypeId::parse('prefix_01h455vb4pex5vsknk084sn02q');
        $this->assertSame('prefix', $tid->prefix());
        $this->assertSame('01h455vb4pex5vsknk084sn02q', $tid->suffix());
        $this->assertSame('01890a5d-ac96-774b-bcce-b302099a8057', $tid->uuid());
    }

    public function testParseWithoutPrefix(): void
    {
        $tid = TypeId::parse('00000000000000000000000000');
        $this->assertSame('', $tid->prefix());
        $this->assertSame('00000000-0000-0000-0000-000000000000', $tid->uuid());
    }

    public function testParseWithUnderscoreInPrefix(): void
    {
        $tid = TypeId::parse('pre_fix_00000000000000000000000000');
        $this->assertSame('pre_fix', $tid->prefix());
        $this->assertSame('00000000-0000-0000-0000-000000000000', $tid->uuid());
    }

    public function testParseEmpty(): void
    {
        $this->expectException(InvalidTypeIdStringException::class);
        TypeId::parse('');
    }

    public function testFromUuid(): void
    {
        $tid = TypeId::fromUuid('prefix', '01890a5d-ac96-774b-bcce-b302099a8057');
        $this->assertSame('prefix', $tid->prefix());
        $this->assertSame('01h455vb4pex5vsknk084sn02q', $tid->suffix());
        $this->assertSame('prefix_01h455vb4pex5vsknk084sn02q', $tid->toString());
    }

    public function testFromBytes(): void
    {
        $bytes = hex2bin('01890a5dac96774bbcceb302099a8057');
        $tid = TypeId::fromBytes('prefix', $bytes);
        $this->assertSame('prefix', $tid->prefix());
        $this->assertSame('01890a5d-ac96-774b-bcce-b302099a8057', $tid->uuid());
        $this->assertSame($bytes, $tid->bytes());
    }

    public function testRoundTrip(): void
    {
        $original = TypeId::generate('test');
        $parsed = TypeId::parse($original->toString());
        $this->assertTrue($original->equals($parsed));
        $this->assertSame($original->uuid(), $parsed->uuid());
    }

    public function testIsZero(): void
    {
        $zero = TypeId::parse('00000000000000000000000000');
        $this->assertTrue($zero->isZero());

        $nonZero = TypeId::generate('user');
        $this->assertFalse($nonZero->isZero());

        // With prefix, isZero is false even if suffix is all zeros
        $prefixed = TypeId::fromUuid('user', '00000000-0000-0000-0000-000000000000');
        $this->assertFalse($prefixed->isZero());
    }

    public function testHasSuffix(): void
    {
        $zero = TypeId::parse('00000000000000000000000000');
        $this->assertFalse($zero->hasSuffix());

        $nonZero = TypeId::generate('user');
        $this->assertTrue($nonZero->hasSuffix());
    }

    public function testJsonSerialize(): void
    {
        $tid = TypeId::parse('prefix_01h455vb4pex5vsknk084sn02q');
        $this->assertSame('"prefix_01h455vb4pex5vsknk084sn02q"', json_encode($tid));
    }

    public function testStringCast(): void
    {
        $tid = TypeId::parse('prefix_01h455vb4pex5vsknk084sn02q');
        $this->assertSame('prefix_01h455vb4pex5vsknk084sn02q', (string) $tid);
    }

    public function testEquals(): void
    {
        $a = TypeId::parse('prefix_01h455vb4pex5vsknk084sn02q');
        $b = TypeId::parse('prefix_01h455vb4pex5vsknk084sn02q');
        $c = TypeId::generate('prefix');

        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
    }

    public function testGenerateProducesValidUuidV7(): void
    {
        $tid = TypeId::generate('test');
        $bytes = $tid->bytes();

        // Check version 7
        $version = (ord($bytes[6]) >> 4) & 0x0F;
        $this->assertSame(7, $version);

        // Check variant
        $variant = (ord($bytes[8]) >> 6) & 0x03;
        $this->assertSame(0x02, $variant);
    }
}
