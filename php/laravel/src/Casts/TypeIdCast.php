<?php

declare(strict_types=1);

namespace TypeId\Laravel\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use TypeId\TypeId;
use TypeId\TypeIdInterface;

/**
 * Eloquent attribute cast for TypeID fields.
 *
 * Usage in a model:
 *   protected function casts(): array {
 *       return ['id' => TypeIdCast::class.':user'];
 *   }
 *
 * Or without prefix validation:
 *   protected function casts(): array {
 *       return ['id' => TypeIdCast::class];
 *   }
 */
final class TypeIdCast implements CastsAttributes
{
    public function __construct(
        private readonly string $prefix = '',
    ) {
    }

    /**
     * @param Model $model
     * @param string $key
     * @param mixed $value
     * @param array<string, mixed> $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?TypeIdInterface
    {
        if ($value === null) {
            return null;
        }

        return TypeId::parse($value);
    }

    /**
     * @param Model $model
     * @param string $key
     * @param mixed $value
     * @param array<string, mixed> $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof TypeIdInterface) {
            return $value->toString();
        }

        if (is_string($value)) {
            // Validate by parsing, then return the canonical form
            return TypeId::parse($value)->toString();
        }

        return null;
    }
}
