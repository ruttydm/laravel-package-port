<?php

namespace App\Catalog;

/**
 * Whether a library's Laravel for Rust or Go requirement includes the framework's latest release.
 *
 * Rust requirements are Cargo version requirements ("0.2", ">=0.1.0, <1.0", "^0.2.1"). Go
 * requirements are the minimum version in go.mod ("v0.1.0"); Go picks the newest release with
 * the same compatibility key, so v0.1.x builds against v0.1 only while the framework is below 1.0.
 */
class FrameworkVersion
{
    /**
     * @return bool|null null when the requirement can't be read.
     */
    public static function supportsLatest(string $language, string $requirement, string $latest): ?bool
    {
        $latestParts = self::parse($latest);

        if ($latestParts === null) {
            return null;
        }

        if ($language === 'go') {
            $required = self::parse($requirement);

            return $required === null ? null : self::compatibilityKey($required) === self::compatibilityKey($latestParts);
        }

        $comparators = array_filter(array_map('trim', explode(',', $requirement)), fn (string $part): bool => $part !== '');

        if ($comparators === []) {
            return null;
        }

        // A requirement ahead of the latest release on the same line, such as ^0.2.1 when 0.2.0 is out, still counts.
        $newestOnLine = $latestParts[0] > 0 ? [$latestParts[0], PHP_INT_MAX, PHP_INT_MAX] : [0, $latestParts[1], PHP_INT_MAX];
        $result = false;

        foreach ([$latestParts, $newestOnLine] as $candidate) {
            $all = true;

            foreach ($comparators as $comparator) {
                $matches = self::matches($comparator, $candidate);

                if ($matches === null) {
                    return null;
                }

                $all = $all && $matches;
            }

            $result = $result || $all;
        }

        return $result;
    }

    /**
     * How many framework releases are newer than the newest one the requirement allows: 0 when it
     * allows the latest, null when the requirement can't be read or no release list is known.
     *
     * @param  list<string>  $releases
     */
    public static function releasesBehind(string $language, string $requirement, array $releases): ?int
    {
        $parsed = array_values(array_filter(array_map(self::parse(...), $releases)));

        if ($parsed === []) {
            return null;
        }

        usort($parsed, fn (array $a, array $b): int => $a <=> $b);
        $allowed = null;

        foreach ($parsed as $release) {
            $matches = $language === 'go' ? self::goAllows($requirement, $release) : self::rustAllows($requirement, $release);

            if ($matches === null) {
                return null;
            }

            if ($matches) {
                $allowed = $release;
            }
        }

        if ($allowed === null) {
            return null;
        }

        return count(array_filter($parsed, fn (array $release): bool => $release > $allowed));
    }

    /**
     * @param  array{int, int, int}  $release
     */
    protected static function goAllows(string $requirement, array $release): ?bool
    {
        $required = self::parse($requirement);

        return $required === null ? null : self::compatibilityKey($required) === self::compatibilityKey($release) && $release >= $required;
    }

    /**
     * @param  array{int, int, int}  $release
     */
    protected static function rustAllows(string $requirement, array $release): ?bool
    {
        $comparators = array_filter(array_map('trim', explode(',', $requirement)), fn (string $part): bool => $part !== '');

        if ($comparators === []) {
            return null;
        }

        foreach ($comparators as $comparator) {
            $matches = self::matches($comparator, $release);

            if ($matches !== true) {
                return $matches;
            }
        }

        return true;
    }

    /**
     * The release line a version belongs to: the major version, or the minor one below 1.0, e.g. "0.2".
     */
    public static function line(string $version): ?string
    {
        $parts = self::parse($version);

        return $parts === null ? null : implode('.', self::compatibilityKey($parts));
    }

    /**
     * @param  array{int, int, int}  $version
     */
    protected static function matches(string $comparator, array $version): ?bool
    {
        if ($comparator === '*') {
            return true;
        }

        if (! preg_match('/^(\^|~|>=|<=|>|<|=)?\s*v?(\d+)(?:\.(\d+|\*))?(?:\.(\d+|\*))?/', $comparator, $match)) {
            return null;
        }

        $operator = $match[1] ?: '^';
        $given = [(int) $match[2], isset($match[3]) && $match[3] !== '*' ? (int) $match[3] : null, isset($match[4]) && $match[4] !== '*' ? (int) $match[4] : null];
        $lower = [$given[0], $given[1] ?? 0, $given[2] ?? 0];

        if (($match[3] ?? null) === '*' || ($match[4] ?? null) === '*') {
            $operator = '~';
        }

        return match ($operator) {
            '>=' => self::compare($version, $lower) >= 0,
            '>' => self::compare($version, $lower) > 0,
            '<=' => self::compare($version, $lower) <= 0,
            '<' => self::compare($version, $lower) < 0,
            '=' => $given[1] === null ? $version[0] === $given[0] : ($given[2] === null ? array_slice($version, 0, 2) === array_slice($lower, 0, 2) : $version === $lower),
            '~' => self::compare($version, $lower) >= 0 && self::compare($version, $given[1] === null ? [$given[0] + 1, 0, 0] : [$given[0], $given[1] + 1, 0]) < 0,
            default => self::compare($version, $lower) >= 0 && self::compare($version, self::caretUpper($given)) < 0,
        };
    }

    /**
     * @param  array{int, ?int, ?int}  $given
     * @return array{int, int, int}
     */
    protected static function caretUpper(array $given): array
    {
        [$major, $minor, $patch] = $given;

        return match (true) {
            $major > 0 || $minor === null => [$major + 1, 0, 0],
            $minor > 0 || $patch === null => [0, $minor + 1, 0],
            default => [0, 0, $patch + 1],
        };
    }

    /**
     * @param  array{int, int, int}  $version
     * @return list<int>
     */
    protected static function compatibilityKey(array $version): array
    {
        return $version[0] > 0 ? [$version[0]] : [0, $version[1]];
    }

    /**
     * @return array{int, int, int}|null
     */
    protected static function parse(string $version): ?array
    {
        if (! preg_match('/v?(\d+)(?:\.(\d+))?(?:\.(\d+))?/', $version, $match)) {
            return null;
        }

        return [(int) $match[1], (int) ($match[2] ?? 0), (int) ($match[3] ?? 0)];
    }

    /**
     * @param  array{int, int, int}  $a
     * @param  array{int, int, int}  $b
     */
    protected static function compare(array $a, array $b): int
    {
        return $a <=> $b;
    }
}
