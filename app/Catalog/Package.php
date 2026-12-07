<?php

namespace App\Catalog;

class Package
{
    /**
     * @param  array<string, Port>  $ports  Keyed by language key.
     * @param  list<string>  $capabilities  Capability slugs from data/capabilities/.
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly string $repository,
        public readonly bool $firstParty,
        public readonly bool $abandoned,
        public readonly array $ports,
        public readonly int $totalDownloads = 0,
        public readonly int $monthlyDownloads = 0,
        public readonly int $stars = 0,
        public readonly array $capabilities = [],
    ) {}

    public function ref(): string
    {
        return Ref::php($this->name);
    }

    public function portFor(Language $language): Port
    {
        return $this->ports[$language->key] ?? Port::needed();
    }

    public function packagistUrl(): string
    {
        return "https://packagist.org/packages/{$this->name}";
    }

    /**
     * The data file path, relative to the repository root.
     */
    public function dataFile(): string
    {
        return "data/packages/{$this->name}.json";
    }

    /**
     * @param  iterable<Language>  $languages
     * @return array<string, mixed>
     */
    public function toArray(iterable $languages): array
    {
        $ports = [];

        foreach ($languages as $language) {
            $ports[$language->key] = $this->portFor($language)->toArray();
        }

        return [
            'name' => $this->name,
            'description' => $this->description,
            'repository' => $this->repository,
            'packagist' => $this->packagistUrl(),
            'first_party' => $this->firstParty,
            'abandoned' => $this->abandoned,
            'downloads' => [
                'total' => $this->totalDownloads,
                'monthly' => $this->monthlyDownloads,
            ],
            'stars' => $this->stars,
            'capabilities' => $this->capabilities,
            'ports' => $ports,
        ];
    }
}
