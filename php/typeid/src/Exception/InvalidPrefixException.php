<?php

declare(strict_types=1);

namespace TypeId\Exception;

final class InvalidPrefixException extends TypeIdException
{
    public static function create(string $prefix, string $reason): self
    {
        return new self(sprintf('Invalid TypeID prefix "%s": %s', $prefix, $reason));
    }
}
