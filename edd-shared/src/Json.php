<?php

declare(strict_types=1);

namespace Edd\Shared;

use RuntimeException;

final class Json
{
    /**
     * @return array<string, mixed>
     */
    public static function decodeArray(string $json): array
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (!\is_array($data)) {
            throw new RuntimeException('Expected JSON to decode to an associative array');
        }

        $result = [];
        foreach ($data as $key => $value) {
            if (!\is_string($key)) {
                throw new RuntimeException('Expected JSON object keys to be strings');
            }
            $result[$key] = $value;
        }

        return $result;
    }

    public static function decodeString(string $json): string
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (!\is_string($data)) {
            throw new RuntimeException('Expected JSON to decode to a string');
        }

        return $data;
    }

    public static function encode(mixed $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }
}
