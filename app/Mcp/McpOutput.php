<?php

namespace App\Mcp;

/**
 * Keeps tool results short for agents: drops internal ranking scores and empty values.
 */
class McpOutput
{
    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function trim(array $data): array
    {
        $trimmed = [];

        foreach ($data as $key => $value) {
            if ($key === 'score' || $value === null || $value === [] || (is_object($value) && (array) $value === [])) {
                continue;
            }

            $trimmed[$key] = is_array($value) ? self::trim($value) : $value;
        }

        return array_is_list($data) ? array_values($trimmed) : $trimmed;
    }
}
