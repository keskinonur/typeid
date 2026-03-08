<?php

declare(strict_types=1);

namespace TypeId\Symfony\Serializer;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use TypeId\TypeId;
use TypeId\TypeIdInterface;

/**
 * Symfony Serializer normalizer for TypeID values.
 *
 * Converts TypeId objects to/from string representation during serialization.
 */
final class TypeIdNormalizer implements NormalizerInterface, DenormalizerInterface
{
    public function normalize(mixed $data, ?string $format = null, array $context = []): string
    {
        assert($data instanceof TypeIdInterface);

        return $data->toString();
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof TypeIdInterface;
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): TypeIdInterface
    {
        return TypeId::parse((string) $data);
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return $type === TypeId::class || $type === TypeIdInterface::class;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            TypeId::class => true,
            TypeIdInterface::class => true,
        ];
    }
}
