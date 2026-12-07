<?php

namespace App\Catalog;

/**
 * Reads what the site needs from a port's parity.toml (the format bowerbird-si's ports use):
 * which PHP package and version it follows, and how many of its abilities are covered,
 * diverged or planned.
 *
 * Only the keys below are read, line by line, so a full TOML parser isn't needed.
 */
class PortManifest
{
    /**
     * @return array{upstream: ?string, upstream_version: ?string, level: ?string, verified: ?string, fixtures: ?int, abilities: int, covered: int, diverged: int, planned: int}|null
     */
    public static function parse(string $toml): ?array
    {
        $section = null;
        $values = [];
        $counts = ['covered' => 0, 'diverged' => 0, 'planned' => 0];
        $abilities = 0;

        foreach (preg_split('/\R/', $toml) as $line) {
            $line = trim(preg_replace('/\s+#.*$/', '', $line));

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (preg_match('/^\[\[\s*ability\s*\]\]$/', $line)) {
                $section = 'ability';
                $abilities++;

                continue;
            }

            if (preg_match('/^\[([^\[\]]+)\]$/', $line, $match)) {
                $section = trim($match[1]);

                continue;
            }

            if (! preg_match('/^([A-Za-z0-9_-]+)\s*=\s*(.+)$/', $line, $match)) {
                continue;
            }

            $value = trim($match[2], " \"'");

            if ($section === 'ability' && $match[1] === 'status' && isset($counts[$value])) {
                $counts[$value]++;
            } elseif ($section !== 'ability') {
                $values["{$section}.{$match[1]}"] = $value;
            }
        }

        if ($abilities === 0 && ! isset($values['upstream.package'])) {
            return null;
        }

        return [
            'upstream' => $values['upstream.package'] ?? null,
            'upstream_version' => $values['upstream.version'] ?? null,
            'level' => $values['parity.level'] ?? null,
            'verified' => $values['parity.verified'] ?? null,
            'fixtures' => isset($values['fixtures.count']) ? (int) $values['fixtures.count'] : null,
            'abilities' => $abilities,
            ...$counts,
        ];
    }

    /**
     * The Laravel for Rust or Go version a port builds against, from Cargo.toml or go.mod.
     */
    public static function frameworkVersion(string $language, string $manifest): ?string
    {
        foreach (preg_split('/\R/', $manifest) as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, '//')) {
                continue;
            }

            if ($language === 'go' && preg_match('#(?:^require\s+)?go\.laravel\.com\s+(v[0-9][^\s]*)#', $line, $match)) {
                return $match[1];
            }

            if ($language === 'rust' && str_contains($line, 'laravel-rust') && ! preg_match('/^laravel-rust-[a-z]/', $line)
                && preg_match('/^(?:laravel-rust\s*=\s*"([^"]+)"|.*(?:^laravel-rust\s*=|package\s*=\s*"laravel-rust").*version\s*=\s*"([^"]+)")/', $line, $match)) {
                return $match[1] !== '' ? $match[1] : $match[2];
            }
        }

        return null;
    }

    /**
     * The crate name declared in a Cargo.toml's [package] section.
     */
    public static function crateName(string $cargoToml): ?string
    {
        return preg_match('/^\[package\]\s*$(?:(?!^\[).)*?^name\s*=\s*"([^"]+)"/ms', $cargoToml, $match) ? $match[1] : null;
    }
}
