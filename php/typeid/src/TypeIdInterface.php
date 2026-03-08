<?php

declare(strict_types=1);

namespace TypeId;

interface TypeIdInterface extends \Stringable, \JsonSerializable
{
    public function prefix(): string;

    public function suffix(): string;

    public function uuid(): string;

    public function bytes(): string;

    public function toString(): string;

    public function isZero(): bool;

    public function hasSuffix(): bool;

    public function equals(self $other): bool;
}
