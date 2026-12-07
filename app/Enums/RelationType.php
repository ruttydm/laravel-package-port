<?php

namespace App\Enums;

/**
 * How a Rust or Go library relates to another package.
 */
enum RelationType: string
{
    case PortOf = 'port-of';
    case SimilarTo = 'similar-to';
    case PluginOf = 'plugin-of';
    case WireCompatibleWith = 'wire-compatible-with';
    case DependsOn = 'depends-on';

    /**
     * The relation an "alternatives" entry in a package file declares with its "relation" field.
     * Entries without one are treated as similar, so an unreviewed entry never claims to be a port.
     */
    public static function fromAlternative(?string $relation): self
    {
        return match ($relation) {
            'port' => self::PortOf,
            'plugin' => self::PluginOf,
            default => self::SimilarTo,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PortOf => 'Port',
            self::SimilarTo => 'Similar',
            self::PluginOf => 'Add-on',
            self::WireCompatibleWith => 'Wire-compatible',
            self::DependsOn => 'Depends on',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::PortOf => 'A direct port of the package.',
            self::SimilarTo => 'Covers the same need, but isn\'t a port of the package.',
            self::PluginOf => 'A plugin or add-on for the package.',
            self::WireCompatibleWith => 'Reads and writes the same tables, sessions or serialized formats, so PHP and this library can run side by side.',
            self::DependsOn => 'Needs the package to work.',
        };
    }

    /**
     * Whether a library with this relation to a PHP package solves that package's need, so it
     * inherits the package's capabilities and can be suggested in its place.
     */
    public function isEquivalent(): bool
    {
        return in_array($this, [self::PortOf, self::SimilarTo], true);
    }
}
