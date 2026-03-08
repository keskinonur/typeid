<?php

declare(strict_types=1);

namespace TypeId\Symfony\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use TypeId\TypeId;
use TypeId\TypeIdInterface;

/**
 * Doctrine DBAL type for TypeID columns.
 *
 * Stores TypeIDs as VARCHAR strings in the database.
 *
 * Registration:
 *   Type::addType('typeid', TypeIdType::class);
 *
 * Or in Symfony config:
 *   doctrine:
 *     dbal:
 *       types:
 *         typeid: TypeId\Symfony\Doctrine\TypeIdType
 *
 * Entity usage:
 *   #[ORM\Column(type: 'typeid')]
 *   private TypeIdInterface $id;
 */
final class TypeIdType extends Type
{
    public const NAME = 'typeid';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        $column['length'] = $column['length'] ?? 90;

        return $platform->getStringTypeDeclarationSQL($column);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?TypeIdInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        return TypeId::parse((string) $value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof TypeIdInterface) {
            return $value->toString();
        }

        return (string) $value;
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
