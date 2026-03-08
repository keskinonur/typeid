<?php

declare(strict_types=1);

namespace TypeId\Exception;

final class InvalidTypeIdStringException extends TypeIdException
{
    public static function create(string $input, string $reason): self
    {
        return new self(sprintf('Invalid TypeID string "%s": %s', $input, $reason));
    }
}
