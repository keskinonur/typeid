<?php

declare(strict_types=1);

namespace TypeId;

use TypeId\Exception\InvalidPrefixException;
use TypeId\Exception\InvalidSuffixException;
use TypeId\Exception\InvalidTypeIdStringException;

final class Validator
{
    private const PREFIX_PATTERN = '/^([a-z]([a-z_]{0,61}[a-z])?)?$/';

    private const SUFFIX_ALPHABET = '0123456789abcdefghjkmnpqrstvwxyz';

    /**
     * @throws InvalidPrefixException
     */
    public static function validatePrefix(string $prefix): void
    {
        if ($prefix === '') {
            return;
        }

        if (strlen($prefix) > 63) {
            throw InvalidPrefixException::create($prefix, 'must be at most 63 characters');
        }

        if (!preg_match(self::PREFIX_PATTERN, $prefix)) {
            throw InvalidPrefixException::create($prefix, 'must contain only lowercase letters [a-z] and underscores, and must start and end with a letter');
        }
    }

    /**
     * @throws InvalidSuffixException
     */
    public static function validateSuffix(string $suffix): void
    {
        if (strlen($suffix) !== 26) {
            throw InvalidSuffixException::create($suffix, 'must be exactly 26 characters');
        }

        for ($i = 0; $i < 26; $i++) {
            if (strpos(self::SUFFIX_ALPHABET, $suffix[$i]) === false) {
                throw InvalidSuffixException::create($suffix, sprintf(
                    'invalid character "%s" at position %d',
                    $suffix[$i],
                    $i
                ));
            }
        }

        // Overflow check: first character must be <= '7'
        if ($suffix[0] > '7') {
            throw InvalidSuffixException::create($suffix, 'exceeds 128-bit maximum (first character must be 0-7)');
        }
    }

    /**
     * Split and validate a TypeID string into prefix and suffix parts.
     *
     * @return array{string, string} [prefix, suffix]
     * @throws InvalidTypeIdStringException
     */
    public static function splitTypeIdString(string $input): array
    {
        if ($input === '') {
            throw InvalidTypeIdStringException::create($input, 'cannot be empty');
        }

        // Find the last underscore - this is the separator
        $lastUnderscore = strrpos($input, '_');

        if ($lastUnderscore === false) {
            // No underscore: entire string is the suffix, prefix is empty
            return ['', $input];
        }

        if ($lastUnderscore === 0) {
            // Starts with underscore: prefix would be empty but separator is present
            throw InvalidTypeIdStringException::create($input, 'separator present but prefix is empty');
        }

        $prefix = substr($input, 0, $lastUnderscore);
        $suffix = substr($input, $lastUnderscore + 1);

        if ($suffix === '' || $suffix === false) {
            throw InvalidTypeIdStringException::create($input, 'suffix is missing after separator');
        }

        return [$prefix, $suffix];
    }
}
