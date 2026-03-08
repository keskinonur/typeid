<?php

declare(strict_types=1);

namespace TypeId\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TypeId\Exception\TypeIdException;
use TypeId\TypeId;

final class SpecInvalidTest extends TestCase
{
    private static function specPath(string $file): string
    {
        $local = __DIR__ . '/../../../spec/' . $file;
        if (file_exists($local)) {
            return $local;
        }
        return '/spec/' . $file;
    }

    public static function invalidCasesProvider(): \Generator
    {
        $path = self::specPath('invalid.json');
        $cases = json_decode(file_get_contents($path), true);

        foreach ($cases as $case) {
            yield $case['name'] => [$case['typeid'], $case['description']];
        }
    }

    #[DataProvider('invalidCasesProvider')]
    public function testRejectInvalidTypeId(string $typeIdStr, string $description): void
    {
        $this->expectException(TypeIdException::class);
        TypeId::parse($typeIdStr);
    }
}
