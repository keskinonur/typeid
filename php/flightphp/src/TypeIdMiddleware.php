<?php

declare(strict_types=1);

namespace TypeId\FlightPhp;

use flight\Engine;
use TypeId\TypeId;
use TypeId\TypeIdInterface;

/**
 * FlightPHP integration for TypeID.
 *
 * Registers helper methods on the Flight engine.
 *
 * Usage:
 *   $app = Flight::app();
 *   TypeIdMiddleware::register($app);
 *
 *   // Then in routes:
 *   $app->typeid('user');            // Generate new TypeID
 *   $app->parseTypeId($string);      // Parse a TypeID string
 */
final class TypeIdMiddleware
{
    public static function register(Engine $app): void
    {
        $app->map('typeid', function (string $prefix = ''): TypeIdInterface {
            return TypeId::generate($prefix);
        });

        $app->map('parseTypeId', function (string $typeIdString): TypeIdInterface {
            return TypeId::parse($typeIdString);
        });

        $app->map('typeIdFromUuid', function (string $prefix, string $uuid): TypeIdInterface {
            return TypeId::fromUuid($prefix, $uuid);
        });
    }
}
