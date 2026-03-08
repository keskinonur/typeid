<?php

declare(strict_types=1);

namespace TypeId\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TypeId\TypeId;

final class SpecValidTest extends TestCase
{
    private static function specPath(string $file): string
    {
        // Local repo layout: tests/ -> typeid/ -> php/ -> repo root -> spec/
        $local = __DIR__ . '/../../../spec/' . $file;
        if (file_exists($local)) {
            return $local;
        }
        // Docker: spec mounted at /spec
        return '/spec/' . $file;
    }

    public static function validCasesProvider(): \Generator
    {
        $path = self::specPath('valid.json');
        $cases = json_decode(file_get_contents($path), true);

        foreach ($cases as $case) {
            yield $case['name'] => [$case['typeid'], $case['prefix'], $case['uuid']];
        }
    }

    #[DataProvider('validCasesProvider')]
    public function testParseValidTypeId(string $typeIdStr, string $expectedPrefix, string $expectedUuid): void
    {
        $tid = TypeId::parse($typeIdStr);

        $this->assertSame($expectedPrefix, $tid->prefix(), "Prefix mismatch for: {$typeIdStr}");
        $this->assertSame($expectedUuid, $tid->uuid(), "UUID mismatch for: {$typeIdStr}");
    }

    #[DataProvider('validCasesProvider')]
    public function testEncodeFromUuid(string $expectedTypeId, string $prefix, string $uuid): void
    {
        $tid = TypeId::fromUuid($prefix, $uuid);

        $this->assertSame($expectedTypeId, $tid->toString(), "Encoding mismatch for prefix={$prefix} uuid={$uuid}");
    }

    #[DataProvider('validCasesProvider')]
    public function testRoundTrip(string $typeIdStr, string $prefix, string $uuid): void
    {
        $parsed = TypeId::parse($typeIdStr);
        $reencoded = $parsed->toString();

        $this->assertSame($typeIdStr, $reencoded, "Round-trip failed for: {$typeIdStr}");
    }
}
