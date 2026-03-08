<?php

declare(strict_types=1);

namespace TypeId;

use TypeId\Exception\InvalidPrefixException;
use TypeId\Exception\InvalidSuffixException;
use TypeId\Exception\InvalidTypeIdStringException;
use TypeId\Exception\TypeIdException;

final class TypeId implements TypeIdInterface
{
    private const ZERO_SUFFIX = '00000000000000000000000000';

    private function __construct(
        private readonly string $prefix,
        private readonly string $suffix,
        private readonly string $uuidBytes,
    ) {
    }

    /**
     * Generate a new TypeID with a random UUIDv7 suffix.
     *
     * @throws InvalidPrefixException
     */
    public static function generate(string $prefix = ''): self
    {
        Validator::validatePrefix($prefix);

        $bytes = UuidV7::generate();
        $suffix = Base32::encode($bytes);

        return new self($prefix, $suffix, $bytes);
    }

    /**
     * Parse a TypeID from its canonical string representation.
     *
     * @throws InvalidTypeIdStringException|InvalidPrefixException|InvalidSuffixException
     */
    public static function parse(string $typeIdString): self
    {
        [$prefix, $suffix] = Validator::splitTypeIdString($typeIdString);

        Validator::validatePrefix($prefix);
        Validator::validateSuffix($suffix);

        $bytes = Base32::decode($suffix);

        return new self($prefix, $suffix, $bytes);
    }

    /**
     * Create a TypeID from a prefix and a hex-formatted UUID string.
     *
     * @throws InvalidPrefixException|TypeIdException
     */
    public static function fromUuid(string $prefix, string $uuid): self
    {
        Validator::validatePrefix($prefix);

        $bytes = UuidV7::fromHex($uuid);
        $suffix = Base32::encode($bytes);

        return new self($prefix, $suffix, $bytes);
    }

    /**
     * Create a TypeID from a prefix and raw 16-byte UUID.
     *
     * @throws InvalidPrefixException
     */
    public static function fromBytes(string $prefix, string $bytes): self
    {
        Validator::validatePrefix($prefix);

        if (strlen($bytes) !== 16) {
            throw new TypeIdException('UUID bytes must be exactly 16 bytes, got ' . strlen($bytes));
        }

        $suffix = Base32::encode($bytes);

        return new self($prefix, $suffix, $bytes);
    }

    public function prefix(): string
    {
        return $this->prefix;
    }

    public function suffix(): string
    {
        return $this->suffix;
    }

    public function uuid(): string
    {
        return UuidV7::toHex($this->uuidBytes);
    }

    public function bytes(): string
    {
        return $this->uuidBytes;
    }

    public function toString(): string
    {
        if ($this->prefix === '') {
            return $this->suffix;
        }

        return $this->prefix . '_' . $this->suffix;
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    public function isZero(): bool
    {
        return $this->prefix === '' && $this->suffix === self::ZERO_SUFFIX;
    }

    public function hasSuffix(): bool
    {
        return $this->suffix !== self::ZERO_SUFFIX;
    }

    public function equals(TypeIdInterface $other): bool
    {
        return $this->prefix === $other->prefix()
            && $this->suffix === $other->suffix();
    }

    public function jsonSerialize(): string
    {
        return $this->toString();
    }
}
