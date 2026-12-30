<?php

declare(strict_types=1);

namespace App\Tests;

/**
 * Reads values from decoded JSON.
 */
trait JsonAccess
{
    /**
     * The value at the path of keys, null if there is none.
     */
    protected static function at(mixed $json, int|string ...$path): mixed
    {
        foreach ($path as $key) {
            if (!\is_array($json)) {
                return null;
            }

            $json = $json[$key] ?? null;
        }

        return $json;
    }

    /**
     * The value at the path of keys as text; the test fails if it is not a scalar.
     */
    protected static function textAt(mixed $json, int|string ...$path): string
    {
        $value = self::at($json, ...$path);
        self::assertIsScalar($value);

        return (string) $value;
    }
}
