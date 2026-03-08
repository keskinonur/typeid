<?php

declare(strict_types=1);

namespace TypeId\Symfony\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * Validates that a value is a valid TypeID string.
 *
 * Usage:
 *   #[TypeIdConstraint]                     // Any valid TypeID
 *   #[TypeIdConstraint(prefix: 'user')]     // Must have 'user' prefix
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class TypeIdConstraint extends Constraint
{
    public string $message = 'The value "{{ value }}" is not a valid TypeID.';
    public string $prefixMessage = 'The TypeID prefix must be "{{ expected }}", got "{{ actual }}".';

    public function __construct(
        public readonly ?string $prefix = null,
        mixed $options = null,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct($options, $groups, $payload);
    }
}
