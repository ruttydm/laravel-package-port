<?php

namespace App\Catalog;

/**
 * A package's identity across the catalog, such as "php:spatie/laravel-permission" or
 * "go:github.com/redzuandikasasmito/laragox/activitylog".
 *
 * Rust and Go refs come from the source URL, so the same repository listed under several
 * packages is one library, and a monorepo subdirectory is its own library.
 */
class Ref
{
    public static function php(string $package): string
    {
        return 'php:'.strtolower($package);
    }

    /**
     * The ref for a Rust or Go package at the given URL.
     *
     * GitHub tree and blob URLs keep their path but drop the branch, pkg.go.dev URLs become
     * their module path, and casing, ".git" and trailing slashes are ignored.
     */
    public static function forUrl(string $language, string $url): string
    {
        return "{$language}:".self::normalizeUrl($url);
    }

    public static function normalizeUrl(string $url): string
    {
        $parts = parse_url(trim($url));
        $host = preg_replace('/^www\./', '', strtolower($parts['host'] ?? ''));
        $segments = array_values(array_filter(explode('/', strtolower($parts['path'] ?? '')), fn (string $segment): bool => $segment !== ''));

        if ($host === 'pkg.go.dev') {
            return implode('/', $segments);
        }

        if ($host === 'github.com' && count($segments) >= 2) {
            $segments[1] = preg_replace('/\.git$/', '', $segments[1]);

            if (in_array($segments[2] ?? null, ['tree', 'blob'], true)) {
                array_splice($segments, 2, 2);
            }
        }

        return rtrim(implode('/', [$host, ...$segments]), '/');
    }

    /**
     * The language part of a ref, e.g. "go" for "go:github.com/acme/thing".
     */
    public static function language(string $ref): string
    {
        return strstr($ref, ':', true) ?: '';
    }

    /**
     * The ref without its language prefix.
     */
    public static function path(string $ref): string
    {
        return substr($ref, strlen(self::language($ref)) + 1);
    }
}
