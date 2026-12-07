<?php

namespace App\Catalog;

use App\Enums\PortStatus;
use App\Enums\RelationType;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Answers "what do I use in Rust or Go instead of this PHP package?", for one package, a
 * capability, or a whole composer.json. The site, the JSON API and the MCP server share it.
 */
class EquivalentFinder
{
    /**
     * How many libraries one owner can create within a few days before they are flagged.
     */
    public const BURST_THRESHOLD = 10;

    /**
     * How many framework releases a library can fall behind before it ranks below current ones.
     */
    public const RELEASES_BEHIND_THRESHOLD = 2;

    public function __construct(protected PortCatalog $catalog) {}

    /**
     * The Rust or Go options for a PHP package, best first.
     *
     * @return array<string, mixed>
     */
    public function forPackage(string $name, string $language): array
    {
        $name = strtolower(trim($name));
        $package = $this->catalog->packages()->first(fn (Package $package): bool => $package->name === $name);

        if ($package === null) {
            return $this->common($name, $language) ?? $this->untracked($name, $language);
        }

        $port = $package->ports[$language] ?? Port::needed();
        $options = $this->optionsFor($package->ref(), $language);

        return [
            'package' => $package->name,
            'tracked' => true,
            'language' => $language,
            'status' => $port->status->value,
            'notes' => $port->notes,
            'capabilities' => $package->capabilities,
            'built_in' => $this->builtInNotes($package->capabilities, $language),
            'best' => $port->status === PortStatus::Ported || $port->status === PortStatus::InProgress ? ($options[0] ?? null) : null,
            'options' => $options,
            'also_consider' => $port->status === PortStatus::NotApplicable
                ? []
                : $this->capabilityOptions($package->capabilities, $language, exclude: [$package->ref(), ...array_column($options, 'ref')]),
            'gaps' => $this->gaps($port, $options),
        ];
    }

    /**
     * Libraries related to one PHP package, ranked: the curated main entry, then official,
     * direct ports, add-ons and similar packages; verified and Laravel-specific ones first.
     *
     * @return list<array<string, mixed>>
     */
    public function optionsFor(string $target, string $language): array
    {
        return $this->catalog->listedLibraries()
            ->filter(fn (Library $library): bool => $library->language === $language && $library->relationsTo($target) !== [])
            ->map(fn (Library $library): array => $this->option($library, $library->relationsTo($target)))
            ->sortByDesc('score')
            ->values()
            ->all();
    }

    /**
     * Search the package directory: Rust and Go libraries matching every word of the query in
     * their name, description, capabilities or the PHP packages they relate to. Exact matches
     * on a name or a related PHP package come first, then names, then everything else; within
     * each group the usual ranking applies.
     *
     * @return array{query: string, capabilities: list<array<string, mixed>>, packages: list<array<string, mixed>>, libraries: list<array<string, mixed>>, total: int}
     */
    public function search(string $query, ?string $language = null, ?string $capability = null, int $limit = 60): array
    {
        $query = Str::lower(trim($query));
        $words = collect(preg_split('/\s+/', $query))->filter()->values();
        $matches = fn (string $haystack): bool => $words->every(fn (string $word): bool => str_contains(Str::lower($haystack), $word));
        $capabilities = $this->catalog->capabilities();
        $packages = $this->catalog->packages()->keyBy(fn (Package $package): string => $package->ref());

        $results = $this->catalog->listedLibraries()
            ->filter(fn (Library $library): bool => $language === null || $library->language === $language)
            ->filter(fn (Library $library): bool => $capability === null || in_array($capability, $library->capabilities, true))
            ->map(function (Library $library) use ($query, $words, $matches, $capabilities): ?array {
                $phpTargets = collect($library->relations)->map(fn (Relation $relation): string => $relation->target)->filter(fn (string $target): bool => str_starts_with($target, 'php:'))->unique();
                $names = Str::lower(implode(' ', [$library->name, Ref::path($library->ref), ...$library->aliases]));

                if ($words->isNotEmpty()) {
                    $haystack = implode(' ', [
                        $names,
                        $library->description ?? '',
                        ...$phpTargets->map(fn (string $target): string => Str::after($target, 'php:')),
                        ...collect($library->capabilities)->flatMap(fn (string $slug): array => [$slug, $capabilities->get($slug)?->name ?? '', ...($capabilities->get($slug)?->aliases ?? [])]),
                    ]);

                    if (! $matches($haystack)) {
                        return null;
                    }
                }

                $exactPackage = $words->isNotEmpty() && $phpTargets->contains(Ref::php($query));
                $relevance = match (true) {
                    $words->isEmpty() => 0,
                    $exactPackage || Str::lower($library->name) === $query => 3,
                    $matches($names) => 2,
                    default => 1,
                };
                $relations = $exactPackage
                    ? $library->relationsTo(Ref::php($query))
                    : collect($library->relations)->filter(fn (Relation $relation): bool => str_starts_with($relation->target, 'php:'))
                        ->sortBy(fn (Relation $relation): int => array_search($relation->type, RelationType::cases(), true))->values()->all();

                return ['relevance' => $relevance, ...$this->option($library, $relations)];
            })
            ->filter()
            ->sortBy([['relevance', 'desc'], ['score', 'desc']])
            ->values();

        return [
            'query' => $query,
            'capabilities' => $words->isEmpty() ? [] : $capabilities
                ->filter(fn (Capability $found): bool => $matches(implode(' ', [$found->slug, $found->name, ...$found->aliases])))
                ->map(fn (Capability $found): array => ['slug' => $found->slug, 'name' => $found->name, 'area' => $found->area])
                ->values()
                ->all(),
            'packages' => $words->isEmpty() ? [] : $packages
                ->filter(fn (Package $package): bool => $matches("{$package->name} {$package->description}"))
                ->take(3)
                ->map(fn (Package $package): array => [
                    'name' => $package->name,
                    'statuses' => $this->catalog->languages()->mapWithKeys(fn ($each): array => [$each->key => ($package->ports[$each->key] ?? Port::needed())->status])->all(),
                ])
                ->values()
                ->all(),
            'libraries' => $results->take($limit)->all(),
            'total' => $results->count(),
        ];
    }

    /**
     * The most popular listed libraries built for the framework, most popular first. The
     * frameworks themselves and general-purpose libraries are left out. See Library::popularity().
     *
     * @return list<array<string, mixed>>
     */
    public function popular(?string $language = null, int $limit = 10): array
    {
        $frameworks = $this->catalog->languages()
            ->filter(fn ($each): bool => $each->frameworkUrl !== null)
            ->map(fn ($each): string => Ref::forUrl($each->key, $each->frameworkUrl))
            ->all();

        return $this->catalog->listedLibraries()
            ->filter(fn (Library $library): bool => ! $library->generalPurpose && ! in_array($library->ref, $frameworks, true))
            ->filter(fn (Library $library): bool => $language === null || $library->language === $language)
            ->sortByDesc(fn (Library $library): int => $library->popularity())
            ->take($limit)
            ->map(fn (Library $library): array => [
                ...$this->option($library, collect($library->relations)->filter(fn (Relation $relation): bool => str_starts_with($relation->target, 'php:'))->values()->all()),
                'popularity' => $library->popularity(),
            ])
            ->values()
            ->all();
    }

    /**
     * Everything that meets a capability in one language: implementations of each PHP package
     * that has it, plus native libraries.
     *
     * @return array<string, mixed>|null
     */
    public function forCapability(string $slug, ?string $language = null): ?array
    {
        $capability = $this->catalog->capabilities()->get($slug);

        if ($capability === null) {
            return null;
        }

        $languages = $language === null ? $this->catalog->languages()->pluck('key')->all() : [$language];
        $packages = $this->catalog->packages()->filter(fn (Package $package): bool => in_array($slug, $package->capabilities, true))->values();

        return [
            ...$capability->toArray(),
            'php_packages' => $packages->map(fn (Package $package): array => [
                'name' => $package->name,
                'ref' => $package->ref(),
                'description' => $package->description,
                'monthly_downloads' => $package->monthlyDownloads,
                'statuses' => collect($languages)->mapWithKeys(fn (string $key): array => [$key => ($package->ports[$key] ?? Port::needed())->status->value])->all(),
            ])->all(),
            'libraries' => collect($languages)->mapWithKeys(fn (string $key): array => [
                $key => $this->capabilityOptions([$slug], $key),
            ])->all(),
        ];
    }

    /**
     * A migration plan for a composer.json: one row per required package.
     *
     * @param  array<string, mixed>  $composer
     * @return array{language: string, summary: array<string, int>, dependencies: list<array<string, mixed>>}
     */
    public function planComposer(array $composer, string $language): array
    {
        $dependencies = collect([
            ...array_map(fn (string $name): array => [$name, false], array_keys(is_array($composer['require'] ?? null) ? $composer['require'] : [])),
            ...array_map(fn (string $name): array => [$name, true], array_keys(is_array($composer['require-dev'] ?? null) ? $composer['require-dev'] : [])),
        ])->unique(0)->values();

        $rows = $dependencies->map(function (array $dependency) use ($language): array {
            [$name, $dev] = $dependency;

            if ($this->isPlatform($name)) {
                return ['package' => $name, 'dev' => $dev, 'kind' => 'framework', 'status' => 'framework', 'notes' => 'Part of PHP or Laravel itself; the framework in this language takes its place.'];
            }

            $result = $this->forPackage($name, $language);

            return [
                'package' => $name,
                'dev' => $dev,
                'kind' => $result['tracked'] ? 'tracked' : ($result['common'] ?? false ? 'common' : 'untracked'),
                ...Arr::only($result, ['status', 'notes', 'capabilities', 'built_in', 'best', 'gaps']),
                'options' => array_slice($result['options'], 0, 5),
                'also_consider' => array_slice($result['also_consider'], 0, 3),
            ];
        })->all();

        return [
            'language' => $language,
            'summary' => collect($rows)->countBy(fn (array $row): string => $this->verdict($row))->all(),
            'dependencies' => array_map(fn (array $row): array => ['verdict' => $this->verdict($row), ...$row], $rows),
        ];
    }

    /**
     * One word for a plan row: ready, in-progress, built-in, not-needed, use-library, similar-only, missing, framework or unknown.
     *
     * @param  array<string, mixed>  $row
     */
    protected function verdict(array $row): string
    {
        return match (true) {
            $row['kind'] === 'framework' => 'framework',
            $row['kind'] === 'untracked' => $row['also_consider'] === [] ? 'unknown' : 'similar-only',
            $row['kind'] === 'common' && $row['status'] === 'library' => 'use-library',
            $row['status'] === PortStatus::Ported->value => 'ready',
            $row['status'] === PortStatus::InProgress->value => 'in-progress',
            $row['status'] === PortStatus::BuiltIn->value => 'built-in',
            $row['status'] === PortStatus::NotApplicable->value => 'not-needed',
            $row['options'] !== [] || $row['also_consider'] !== [] => 'similar-only',
            default => 'missing',
        };
    }

    /**
     * A common PHP package that isn't a Laravel package, from data/common-packages.json.
     *
     * @return array<string, mixed>|null
     */
    protected function common(string $name, string $language): ?array
    {
        $common = $this->catalog->commonPackages()->get($name);
        $port = $common['ports'][$language] ?? null;

        if ($port === null) {
            return null;
        }

        $libraries = array_map(fn (array $library): array => [
            ...$library,
            'relation' => RelationType::SimilarTo->value,
            'relation_label' => 'Library',
            'general_purpose' => false,
            'official' => false,
            'verified' => [],
        ], $port['libraries']);

        return [
            'package' => $name,
            'tracked' => false,
            'common' => true,
            'language' => $language,
            'status' => $port['status'],
            'notes' => $port['notes'],
            'capabilities' => [],
            'built_in' => null,
            'best' => $libraries[0] ?? null,
            'options' => $libraries,
            'also_consider' => [],
            'gaps' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function untracked(string $name, string $language): array
    {
        $capabilities = $this->guessCapabilities($name);

        return [
            'package' => $name,
            'tracked' => false,
            'language' => $language,
            'status' => null,
            'notes' => 'Not on the list. Packages with at least 1,000 monthly downloads can be added; see CONTRIBUTING.md.',
            'capabilities' => $capabilities,
            'built_in' => $this->builtInNotes($capabilities, $language),
            'best' => null,
            'options' => [],
            'also_consider' => $this->capabilityOptions($capabilities, $language),
            'gaps' => [],
        ];
    }

    /**
     * Capabilities whose slug or aliases appear in an untracked package's name, e.g.
     * "acme/laravel-rbac" matches the "rbac" alias of roles-and-permissions.
     *
     * @return list<string>
     */
    protected function guessCapabilities(string $name): array
    {
        $words = collect(preg_split('/[^a-z0-9]+/', Str::after($name, '/')))
            ->reject(fn (string $word): bool => in_array($word, ['', 'laravel', 'php', 'eloquent', 'package', 'for'], true));
        $haystack = ' '.$words->join(' ').' ';

        return $this->catalog->capabilities()
            ->filter(function (Capability $capability) use ($haystack): bool {
                foreach ([str_replace('-', ' ', $capability->slug), ...$capability->aliases] as $term) {
                    if (strlen($term) > 2 && str_contains($haystack, ' '.strtolower($term).' ')) {
                        return true;
                    }
                }

                return false;
            })
            ->keys()
            ->all();
    }

    /**
     * Libraries in a language with any of the given capabilities, ranked.
     *
     * @param  list<string>  $capabilities
     * @param  list<string>  $exclude  Refs to leave out.
     * @return list<array<string, mixed>>
     */
    protected function capabilityOptions(array $capabilities, string $language, array $exclude = []): array
    {
        if ($capabilities === []) {
            return [];
        }

        return $this->catalog->listedLibraries()
            ->filter(fn (Library $library): bool => $library->language === $language
                && ! in_array($library->ref, $exclude, true)
                && array_intersect($capabilities, $library->capabilities) !== [])
            ->map(fn (Library $library): array => $this->option($library, collect($library->relations)->filter(fn (Relation $relation): bool => str_starts_with($relation->target, 'php:'))->values()->all()))
            ->sortByDesc('score')
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $capabilities
     */
    protected function builtInNotes(array $capabilities, string $language): ?string
    {
        return $this->catalog->capabilities()->only($capabilities)
            ->map(fn (Capability $capability): ?string => $capability->builtIn[$language] ?? null)
            ->filter()
            ->first();
    }

    /**
     * What a port leaves out, from its notes and its parity manifest.
     *
     * @param  list<array<string, mixed>>  $options
     * @return list<string>
     */
    protected function gaps(Port $port, array $options): array
    {
        $gaps = [];

        if ($port->notes !== null && preg_match('/\b(no |not |without|missing|lacks|isn\'t|doesn\'t|yet\b|only )/i', $port->notes)) {
            $gaps[] = $port->notes;
        }

        $parity = $options[0]['parity'] ?? null;

        if ($parity !== null && (($parity['diverged'] ?? 0) > 0 || ($parity['planned'] ?? 0) > 0)) {
            $gaps[] = "Parity manifest: {$parity['covered']} of {$parity['abilities']} abilities covered, {$parity['diverged']} diverged, {$parity['planned']} planned.";
        }

        $framework = $options[0]['framework'] ?? null;

        if (($framework['supports_latest'] ?? null) === false) {
            $gaps[] = "Built against the framework at {$framework['requirement']}".($framework['releases_behind'] ? ", {$framework['releases_behind']} releases behind" : '')."; the latest release is {$framework['latest']}.";
        }

        return $gaps;
    }

    /**
     * @param  list<Relation>  $relations  Its relations to the package being looked up, strongest first.
     * @return array<string, mixed>
     */
    protected function option(Library $library, array $relations): array
    {
        $strongest = $relations[0] ?? null;
        $main = collect($relations)->contains(fn (Relation $relation): bool => $relation->main);
        $official = collect($relations)->contains(fn (Relation $relation): bool => $relation->official);
        $wire = collect($relations)->first(fn (Relation $relation): bool => $relation->type === RelationType::WireCompatibleWith);
        $framework = $this->catalog->frameworkSupport($library);
        $behind = ($framework['supports_latest'] ?? null) === false;
        $farBehind = ($framework['releases_behind'] ?? 0) >= self::RELEASES_BEHIND_THRESHOLD;

        $score = ($main ? 1000 : 0)
            + ($official ? 500 : 0)
            + match ($strongest?->type) {
                RelationType::PortOf => 300,
                RelationType::PluginOf => 150,
                RelationType::SimilarTo => 100,
                default => 0,
            }
        + ($library->isVerified() ? 80 : 0)
        + ($wire ? 40 : 0)
        + ($library->status === PortStatus::Ported ? 30 : 0)
        + (($framework['supports_latest'] ?? null) === true ? 40 : 0)
        - ($farBehind ? 150 : 0)
        - ($this->isBurst($library, $official) ? 50 : 0)
        - ($library->generalPurpose ? 60 : 0)
        + min(20, (int) (($library->stats['stars'] ?? 0) / 10));

        return [
            'ref' => $library->ref,
            'name' => $library->name,
            'description' => $library->description,
            'url' => $library->url,
            'language' => $library->language,
            'status' => $library->status->value,
            'relation' => $strongest?->type->value,
            'relation_label' => $strongest?->type->label(),
            'relates_to' => $strongest?->target,
            'main' => $main,
            'official' => $official,
            'native' => $library->isNative(),
            'general_purpose' => $library->generalPurpose,
            'wire_compatible' => $wire?->notes,
            'framework' => $framework,
            'verified' => $library->verifications,
            'capabilities' => $library->capabilities,
            'parity' => $library->stats['parity'] ?? null,
            'stats' => Arr::except($library->stats, ['parity']),
            'owner' => $library->owner(),
            'owner_burst' => $burst = $this->catalog->ownerBurst($library),
            'burst_flagged' => $flagged = $this->isBurst($library, $official),
            'reasons' => array_values(array_filter([
                $main ? 'Main entry on the port list' : null,
                $official ? 'By the original package\'s author' : null,
                $strongest ? $strongest->type->description() : null,
                $library->isVerified() ? 'Verified by a reviewer' : null,
                $wire ? "Wire-compatible: {$wire->notes}" : null,
                $behind ? "Requires the framework at {$framework['requirement']}, ".($framework['releases_behind'] ? "{$framework['releases_behind']} releases behind the latest, {$framework['latest']}" : "not the latest {$framework['latest']}") : null,
                $library->generalPurpose ? 'General-purpose library, not built for Laravel' : null,
                $flagged ? "Its owner created {$burst} libraries within a few days of it" : null,
            ])),
            'score' => $score,
        ];
    }

    /**
     * Whether a library came in a burst of new repositories from one owner. Official and
     * verified libraries are never flagged: their author or a reviewer already vouches for them.
     */
    protected function isBurst(Library $library, bool $official): bool
    {
        return ! $official && ! $library->isVerified() && $this->catalog->ownerBurst($library) >= self::BURST_THRESHOLD;
    }

    protected function isPlatform(string $name): bool
    {
        return $name === 'php'
            || str_starts_with($name, 'ext-')
            || str_starts_with($name, 'lib-')
            || in_array($name, ['laravel/framework', 'laravel/laravel', 'composer/composer', 'composer-plugin-api', 'composer-runtime-api'], true)
            || str_starts_with($name, 'illuminate/');
    }

    /**
     * @return Collection<int, string>
     */
    public function languageKeys(): Collection
    {
        return $this->catalog->languages()->pluck('key');
    }
}
