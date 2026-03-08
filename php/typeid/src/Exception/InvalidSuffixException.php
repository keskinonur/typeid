<?php

declare(strict_types=1);

namespace TypeId\Exception;

final class InvalidSuffixException extends TypeIdException
{
    public static function create(string $suffix, string $reason): self
    {
        return new self(sprintf('Invalid TypeID suffix "%s": %s', $suffix, $reason));
    }
}
