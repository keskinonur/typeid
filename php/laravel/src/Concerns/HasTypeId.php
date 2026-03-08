<?php

declare(strict_types=1);

namespace TypeId\Laravel\Concerns;

use TypeId\TypeId;
use TypeId\TypeIdInterface;

/**
 * Eloquent model trait for TypeID support.
 *
 * Usage:
 *   class User extends Model {
 *       use HasTypeId;
 *       public function getTypeIdPrefix(): string { return 'user'; }
 *   }
 *
 * The model's primary key will be auto-generated as a TypeID string.
 * Supports both full TypeID strings and raw UUIDs for lookups.
 */
trait HasTypeId
{
    public function initializeHasTypeId(): void
    {
        $this->incrementing = false;
        $this->keyType = 'string';
    }

    public static function bootHasTypeId(): void
    {
        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = TypeId::generate(
                    $model->getTypeIdPrefix()
                )->toString();
            }
        });
    }

    /**
     * Return the TypeID prefix for this model (e.g. 'user', 'order').
     */
    abstract public function getTypeIdPrefix(): string;

    /**
     * Get the TypeId object for this model's primary key.
     */
    public function getTypeId(): TypeIdInterface
    {
        return TypeId::parse($this->{$this->getKeyName()});
    }

    /**
     * Resolve route binding to support TypeID strings in URLs.
     *
     * Accepts both TypeID format (user_01h...) and raw UUID format.
     */
    public function resolveRouteBinding($value, $field = null): ?self
    {
        $field = $field ?? $this->getRouteKeyName();

        // If the value looks like a TypeID (contains underscore with valid prefix),
        // extract the UUID for lookup. Otherwise, use the value as-is.
        try {
            $typeId = TypeId::parse($value);
            $lookupValue = $typeId->uuid();
        } catch (\Throwable) {
            $lookupValue = $value;
        }

        // Try lookup with the TypeID string first, then UUID
        return $this->where($field, $value)->first()
            ?? $this->where($field, $lookupValue)->first();
    }

    /**
     * Scope: find by TypeID string.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     */
    public function scopeWhereTypeId($query, string|TypeIdInterface $typeId): mixed
    {
        if (is_string($typeId)) {
            $typeId = TypeId::parse($typeId);
        }

        return $query->where($this->getKeyName(), $typeId->toString());
    }

    /**
     * Scope: find by UUID string.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     */
    public function scopeWhereUuid($query, string $uuid): mixed
    {
        $typeId = TypeId::fromUuid($this->getTypeIdPrefix(), $uuid);

        return $query->where($this->getKeyName(), $typeId->toString());
    }
}
