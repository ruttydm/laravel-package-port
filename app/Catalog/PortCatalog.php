<?php

namespace App\Catalog;

use App\Enums\PortStatus;
use App\Exceptions\Catalog\InvalidCatalogData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Symfony\Component\Finder\Finder;

/**
 * Reads the flat-file catalog in data/ that contributors edit via pull requests.
 */
class PortCatalog
{
    /** @var Collection<int, Language>|null */
    protected ?Collection $languages = null;

    /** @var array{generated_at: ?string, packages: array<string, array{total_downloads?: int, monthly_downloads?: int, stars?: int}>}|null */
    protected ?array $stats = null;

    /** @var Collection<int, Package>|null */
    protected ?Collection $packages = null;

    /**
     * @param  int  $topPackageCount  How many of the most-downloaded packages the coverage summaries count.
     */
    public function __construct(
        public readonly string $dataPath,
        public readonly int $topPackageCount = 200,
    ) {}

    /**
     * @return Collection<int, Language>
     */
    public function languages(): Collection
    {
        return $this->languages ??= collect($this->readJson('languages.json'))
            ->map(function (mixed $language, int $index): Language {
                if (! is_array($language) || ! is_string($language['key'] ?? null) || ! is_string($language['name'] ?? null)) {
                    throw InvalidCatalogData::inFile('languages.json', "Entry #{$index} needs a string \"key\" and \"name\".");
                }

                return new Language(
                    key: $language['key'],
                    name: $language['name'],
                    framework: $language['framework'] ?? null,
                    frameworkUrl: $language['framework_url'] ?? null,
                );
            });
    }

    /**
     * All packages, most downloaded first.
     *
     * @return Collection<int, Package>
     */
    public function packages(): Collection
    {
        if ($this->packages !== null) {
            return $this->packages;
        }

        $files = Finder::create()->files()->in($this->path('packages'))->name('*.json')->sortByName();

        return $this->packages = collect(iterator_to_array($files, false))
            ->map(fn (\SplFileInfo $file): Package => $this->parsePackage(
                'packages/'.str_replace('\\', '/', $file->getRelativePathname()),
            ))
            ->sortBy([
                fn (Package $a, Package $b): int => $b->monthlyDownloads <=> $a->monthlyDownloads,
                fn (Package $a, Package $b): int => $b->totalDownloads <=> $a->totalDownloads,
                fn (Package $a, Package $b): int => $a->name <=> $b->name,
            ])
            ->values();
    }

    /**
     * The most-downloaded packages. Coverage only counts these, so it stays comparable as smaller packages are added.
     *
     * @return Collection<int, Package>
     */
    public function topPackages(): Collection
    {
        return $this->packages()->take($this->topPackageCount);
    }

    public function statsGeneratedAt(): ?CarbonImmutable
    {
        $generatedAt = $this->stats()['generated_at'] ?? null;

        return $generatedAt ? CarbonImmutable::parse($generatedAt) : null;
    }

    /**
     * Port progress for each language, across the top packages.
     *
     * @return Collection<int, array{language: Language, counts: array<string, int>, covered: int, total: int, percent: int}>
     */
    public function summaries(): Collection
    {
        $packages = $this->topPackages();

        return $this->languages()->map(function (Language $language) use ($packages): array {
            $counts = collect(PortStatus::cases())
                ->mapWithKeys(fn (PortStatus $status): array => [$status->value => 0])
                ->all();

            foreach ($packages as $package) {
                $counts[$package->portFor($language)->status->value]++;
            }

            $covered = $packages->filter(fn (Package $package): bool => $package->portFor($language)->status->isCovered())->count();

            return [
                'language' => $language,
                'counts' => $counts,
                'covered' => $covered,
                'total' => $packages->count(),
                'percent' => $packages->isEmpty() ? 0 : (int) floor($covered / $packages->count() * 100),
            ];
        });
    }

    /**
     * Load and validate every file, throwing on the first problem.
     */
    public function validate(): void
    {
        $this->languages();
        $this->packages();
    }

    protected function parsePackage(string $relativePath): Package
    {
        $data = $this->readJson($relativePath);
        $fail = fn (string $problem) => throw InvalidCatalogData::inFile($relativePath, $problem);

        foreach (['name', 'description', 'repository'] as $field) {
            if (! is_string($data[$field] ?? null)) {
                $fail("\"{$field}\" is required and must be a string.");
            }
        }

        if ("packages/{$data['name']}.json" !== $relativePath) {
            $fail("\"name\" is [{$data['name']}], so the file should live at data/packages/{$data['name']}.json.");
        }

        if (! is_array($data['ports'] ?? null)) {
            $fail('"ports" is required and must be an object (use {} if there are none yet).');
        }

        $languageKeys = $this->languages()->pluck('key')->all();
        $ports = [];

        foreach ($data['ports'] as $languageKey => $port) {
            if (! in_array($languageKey, $languageKeys, true)) {
                $fail("Unknown language [{$languageKey}]. Use one from data/languages.json.");
            }

            $status = is_array($port) ? PortStatus::tryFrom($port['status'] ?? '') : null;

            if ($status === null) {
                $allowed = implode(', ', array_column(PortStatus::cases(), 'value'));
                $fail("The {$languageKey} port needs a \"status\" of: {$allowed}.");
            }

            if ($status->isPort() && ! filter_var($port['url'] ?? null, FILTER_VALIDATE_URL)) {
                $fail("The {$languageKey} port is [{$status->value}], so it needs a valid \"url\".");
            }

            if (! is_bool($port['official'] ?? false)) {
                $fail("The {$languageKey} port's \"official\" must be true or false.");
            }

            $alternatives = $port['alternatives'] ?? [];

            if (! is_array($alternatives) || ! array_is_list($alternatives)) {
                $fail("The {$languageKey} port's \"alternatives\" must be a list.");
            }

            foreach ($alternatives as $index => $alternative) {
                if (! is_array($alternative) || ! is_string($alternative['name'] ?? null) || ! filter_var($alternative['url'] ?? null, FILTER_VALIDATE_URL)) {
                    $fail("The {$languageKey} port's alternative #{$index} needs a \"name\" and a valid \"url\".");
                }

                if (! is_bool($alternative['official'] ?? false)) {
                    $fail("The {$languageKey} port's alternative #{$index} \"official\" must be true or false.");
                }
            }

            $ports[$languageKey] = new Port(
                status: $status,
                name: $port['name'] ?? null,
                url: $port['url'] ?? null,
                notes: $port['notes'] ?? null,
                alternatives: array_map(
                    fn (array $alternative): array => [
                        'name' => $alternative['name'],
                        'url' => $alternative['url'],
                        'official' => $alternative['official'] ?? false,
                    ],
                    $alternatives,
                ),
                official: $port['official'] ?? false,
            );
        }

        $stats = $this->stats()['packages'][$data['name']] ?? [];

        return new Package(
            name: $data['name'],
            description: $data['description'],
            repository: $data['repository'],
            firstParty: (bool) ($data['first_party'] ?? false),
            abandoned: (bool) ($data['abandoned'] ?? false),
            ports: $ports,
            totalDownloads: (int) ($stats['total_downloads'] ?? 0),
            monthlyDownloads: (int) ($stats['monthly_downloads'] ?? 0),
            stars: (int) ($stats['stars'] ?? 0),
        );
    }

    /**
     * @return array{generated_at: ?string, packages: array<string, array{total_downloads?: int, monthly_downloads?: int, stars?: int}>}
     */
    protected function stats(): array
    {
        if ($this->stats !== null) {
            return $this->stats;
        }

        return $this->stats = is_file($this->path('stats.json'))
            ? $this->readJson('stats.json')
            : ['generated_at' => null, 'packages' => []];
    }

    /**
     * @return array<mixed>
     */
    protected function readJson(string $relativePath): array
    {
        $path = $this->path($relativePath);

        if (! is_file($path)) {
            throw InvalidCatalogData::inFile($relativePath, 'File not found.');
        }

        try {
            $data = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw InvalidCatalogData::inFile($relativePath, "Invalid JSON ({$e->getMessage()}).");
        }

        if (! is_array($data)) {
            throw InvalidCatalogData::inFile($relativePath, 'Expected a JSON object or array.');
        }

        return $data;
    }

    public function path(string $relativePath = ''): string
    {
        return rtrim($this->dataPath, '/').($relativePath === '' ? '' : '/'.$relativePath);
    }
}
