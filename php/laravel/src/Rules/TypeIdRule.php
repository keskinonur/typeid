<?php

declare(strict_types=1);

namespace TypeId\Laravel\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use TypeId\Exception\TypeIdException;
use TypeId\TypeId;

/**
 * Laravel validation rule for TypeID strings.
 *
 * Usage:
 *   'id' => [new TypeIdRule()]           // Any valid TypeID
 *   'id' => [new TypeIdRule('user')]     // Must have 'user' prefix
 */
final class TypeIdRule implements ValidationRule
{
    public function __construct(
        private readonly ?string $expectedPrefix = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value)) {
            $fail('The :attribute must be a string.');
            return;
        }

        try {
            $typeId = TypeId::parse($value);
        } catch (TypeIdException $e) {
            $fail('The :attribute is not a valid TypeID: ' . $e->getMessage());
            return;
        }

        if ($this->expectedPrefix !== null && $typeId->prefix() !== $this->expectedPrefix) {
            $fail(sprintf(
                'The :attribute must have prefix "%s", got "%s".',
                $this->expectedPrefix,
                $typeId->prefix()
            ));
        }
    }
}
