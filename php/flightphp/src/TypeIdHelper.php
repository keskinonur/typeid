<?php

declare(strict_types=1);

namespace TypeId\FlightPhp;

use TypeId\Exception\InvalidPrefixException;
use TypeId\TypeId;
use TypeId\TypeIdInterface;

/**
 * Helper utilities for working with TypeIDs in FlightPHP routes.
 *
 * Usage:
 *   Flight::route('/users/@id', function (string $id) {
 *       $typeId = TypeIdHelper::parseParam($id, 'user');
 *       $uuid = $typeId->uuid();
 *   });
 */
final class TypeIdHelper
{
    /**
     * Parse and validate a route parameter as a TypeID.
     *
     * @param string $value The raw route parameter value
     * @param string|null $expectedPrefix If set, validates the prefix matches
     * @throws InvalidPrefixException If prefix doesn't match expected
     */
    public static function parseParam(string $value, ?string $expectedPrefix = null): TypeIdInterface
    {
        $typeId = TypeId::parse($value);

        if ($expectedPrefix !== null && $typeId->prefix() !== $expectedPrefix) {
            throw InvalidPrefixException::create(
                $typeId->prefix(),
                sprintf('expected prefix "%s", got "%s"', $expectedPrefix, $typeId->prefix())
            );
        }

        return $typeId;
    }
}
