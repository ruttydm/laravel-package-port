<?php

namespace App\Catalog;

/**
 * A need an app has, such as "roles and permissions", met by packages in each language.
 */
class Capability
{
    /**
     * @param  list<string>  $aliases  Other words people search for, e.g. "rbac".
     * @param  array<string, string>  $builtIn  Notes keyed by language key, for frameworks that cover it without a package.
     */
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly string $area,
        public readonly string $description,
        public readonly array $aliases = [],
        public readonly array $builtIn = [],
    ) {}

    /**
     * @return array{slug: string, name: string, area: string, description: string, aliases: list<string>, built_in: object}
     */
    public function toArray(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'area' => $this->area,
            'description' => $this->description,
            'aliases' => $this->aliases,
            'built_in' => (object) $this->builtIn,
        ];
    }
}
