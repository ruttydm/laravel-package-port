<?php

namespace App\Catalog;

use App\Enums\PortStatus;
use App\Enums\RelationType;
use Illuminate\Support\Str;

/**
 * A Rust or Go package. It comes from the port entries in PHP package files, from its own
 * file in data/libraries/, or both, merged by ref.
 */
class Library
{
    /**
     * @param  list<string>  $aliases  Crate names and Go module paths it is listed under.
     * @param  list<string>  $capabilities  Its own capabilities plus those of the PHP packages it ports or is similar to.
     * @param  list<Relation>  $relations
     * @param  list<array{by: string, on: string, notes: ?string}>  $verifications  Reviewers who checked that it works.
     * @param  array<string, mixed>  $stats  Release, download and parity details from data/library-stats.json.
     * @param  ?string  $dataFile  Its file in data/libraries/, relative to the repository root, when it has one.
     */
    public function __construct(
        public readonly string $ref,
        public readonly string $language,
        public readonly string $url,
        public readonly string $name,
        public readonly array $aliases = [],
        public readonly ?string $description = null,
        public readonly PortStatus $status = PortStatus::Ported,
        public readonly bool $generalPurpose = false,
        public readonly array $capabilities = [],
        public readonly array $relations = [],
        public readonly array $verifications = [],
        public readonly array $stats = [],
        public readonly ?string $dataFile = null,
        public readonly bool $inPackageFile = false,
    ) {}

    /**
     * Whether it is shown in the package directory, search and suggestions. Libraries in a package
     * file are curated there and always shown. A library that only has its own file in
     * data/libraries/ also needs a tagged release. Until the weekly refresh confirms that, it
     * is tracked, so it isn't added twice, but hidden.
     */
    public function isListed(): bool
    {
        if ($this->inPackageFile) {
            return true;
        }

        return isset($this->stats['latest_tag']) || isset($this->stats['latest_release']);
    }

    /**
     * Built natively for the framework: not a general-purpose library, and no PHP package lists it as a direct port.
     */
    public function isNative(): bool
    {
        return ! $this->generalPurpose && ! collect($this->relations)->contains(
            fn (Relation $relation): bool => $relation->type === RelationType::PortOf && str_starts_with($relation->target, 'php:'),
        );
    }

    /**
     * How popular it is, by GitHub stars. Crates.io downloads are left out because they count
     * every crate that depends on it: a crate the framework depends on gets a download for each
     * new app and CI build. The Go module proxy publishes no download counts at all.
     */
    public function popularity(): int
    {
        return (int) ($this->stats['stars'] ?? 0);
    }

    public function isVerified(): bool
    {
        return $this->verifications !== [];
    }

    /**
     * The GitHub account or host that publishes it, e.g. "spatie".
     */
    public function owner(): string
    {
        $path = Ref::path($this->ref);

        return str_starts_with($path, 'github.com/')
            ? Str::of($path)->after('github.com/')->before('/')->toString()
            : Str::before($path, '/');
    }

    /**
     * Its relations to one package, strongest first.
     *
     * @return list<Relation>
     */
    public function relationsTo(string $target): array
    {
        return collect($this->relations)
            ->filter(fn (Relation $relation): bool => $relation->target === $target)
            ->sortBy(fn (Relation $relation): int => array_search($relation->type, RelationType::cases(), true))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'ref' => $this->ref,
            'language' => $this->language,
            'name' => $this->name,
            'url' => $this->url,
            'aliases' => $this->aliases,
            'description' => $this->description,
            'status' => $this->status->value,
            'native' => $this->isNative(),
            'listed' => $this->isListed(),
            'general_purpose' => $this->generalPurpose,
            'capabilities' => $this->capabilities,
            'relations' => array_map(fn (Relation $relation): array => $relation->toArray(), $this->relations),
            'verified' => $this->verifications,
            'stats' => (object) $this->stats,
        ];
    }
}
