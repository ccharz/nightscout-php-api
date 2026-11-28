<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Data;

use Ccharz\NightscoutPhpApi\Interfaces\ApiData as ApiDataInterface;
use UnexpectedValueException;

abstract class ApiData implements ApiDataInterface
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * @param  array<mixed>  $api_array
     */
    protected static function getString(array $api_array, string $key): string
    {
        $value = $api_array[$key] ?? null;

        if (! is_string($value)) {
            throw new UnexpectedValueException('Expected "'.$key.'" to be a string');
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $api_array
     */
    protected static function getNullableString(array $api_array, string $key): ?string
    {
        if (! isset($api_array[$key])) {
            return null;
        }

        return self::getString($api_array, $key);
    }

    /**
     * @param  array<mixed>  $api_array
     */
    protected static function getFloat(array $api_array, string $key): float
    {
        $value = $api_array[$key] ?? null;

        if (! is_numeric($value)) {
            throw new UnexpectedValueException('Expected "'.$key.'" to be numeric');
        }

        return (float) $value;
    }

    /**
     * @param  array<mixed>  $api_array
     */
    protected static function getNullableFloat(array $api_array, string $key): ?float
    {
        if (! isset($api_array[$key])) {
            return null;
        }

        return self::getFloat($api_array, $key);
    }

    /**
     * @param  array<mixed>  $api_array
     */
    protected static function getNullableBool(array $api_array, string $key): ?bool
    {
        if (! isset($api_array[$key])) {
            return null;
        }

        if (! is_bool($api_array[$key])) {
            throw new UnexpectedValueException('Expected "'.$key.'" to be a boolean');
        }

        return $api_array[$key];
    }

    /**
     * @param  array<mixed>  $api_array
     * @return array<mixed>
     */
    protected static function getArray(array $api_array, int|string $key): array
    {
        return self::ensureArray($api_array[$key] ?? null, (string) $key);
    }

    /**
     * @return array<mixed>
     */
    protected static function ensureArray(mixed $value, string $key): array
    {
        if (! is_array($value)) {
            throw new UnexpectedValueException('Expected "'.$key.'" to be an array');
        }

        return $value;
    }
}
