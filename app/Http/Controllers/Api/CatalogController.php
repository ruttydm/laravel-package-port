<?php

namespace App\Http\Controllers\Api;

use App\Catalog\Capability;
use App\Catalog\EquivalentFinder;
use App\Catalog\Library;
use App\Catalog\Package;
use App\Catalog\PortCatalog;
use App\Enums\RelationType;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The read-only JSON API at /api/v1, generated from the flat-file catalog in data/.
 */
class CatalogController extends Controller
{
    public function __construct(
        protected PortCatalog $catalog,
        protected EquivalentFinder $finder,
    ) {}

    public function index(): JsonResponse
    {
        $libraries = $this->catalog->listedLibraries();

        return response()->json([
            'name' => 'Laravel across languages',
            'generated_at' => $this->catalog->statsGeneratedAt()?->toIso8601String(),
            'languages' => $this->catalog->languages()->map->toArray()->all(),
            'relation_types' => collect(RelationType::cases())->map(fn (RelationType $type): array => [
                'type' => $type->value,
                'label' => $type->label(),
                'description' => $type->description(),
            ])->all(),
            'latest_framework_versions' => (object) $this->catalog->latestFrameworkVersions(),
            'counts' => [
                'packages' => $this->catalog->packages()->count(),
                'capabilities' => $this->catalog->capabilities()->count(),
                'libraries' => $libraries->count(),
                'native_libraries' => $libraries->filter->isNative()->count(),
            ],
            'links' => [
                'packages' => route('api.packages.index'),
                'capabilities' => route('api.capabilities.index'),
                'libraries' => route('api.libraries.index'),
                'search' => route('api.search').'?q=pdf&language=rust',
                'resolve' => route('api.resolve').'?package=spatie/laravel-permission&language=go',
                'composer_plan' => route('api.composer-plan').'?language=go',
            ],
        ]);
    }

    public function packages(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'capability' => ['nullable', 'string'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $languages = $this->catalog->languages();
        $query = strtolower($validated['q'] ?? '');

        $packages = $this->catalog->packages()
            ->map(fn (Package $package, int $index): array => [...$package->toArray($languages), 'top' => $index < $this->catalog->topPackageCount])
            ->filter(fn (array $package): bool => ! isset($validated['capability']) || in_array($validated['capability'], $package['capabilities'], true))
            ->filter(fn (array $package): bool => $query === '' || str_contains(strtolower($package['name'].' '.$package['description']), $query))
            ->values();

        return response()->json(['data' => $packages->all()]);
    }

    public function package(string $vendor, string $package): JsonResponse
    {
        $name = strtolower("{$vendor}/{$package}");
        $found = $this->catalog->packages()->first(fn (Package $candidate): bool => $candidate->name === $name);

        abort_if($found === null, 404, "Package [{$name}] isn't on the list.");

        return response()->json(['data' => [
            ...$found->toArray($this->catalog->languages()),
            'ref' => $found->ref(),
            'implementations' => $this->catalog->languages()->mapWithKeys(fn ($language): array => [
                $language->key => $this->finder->optionsFor($found->ref(), $language->key),
            ])->all(),
        ]]);
    }

    public function capabilities(): JsonResponse
    {
        $packages = $this->catalog->packages();
        $libraries = $this->catalog->listedLibraries();

        return response()->json(['data' => $this->catalog->capabilities()->values()->map(fn (Capability $capability): array => [
            ...$capability->toArray(),
            'php_package_count' => $packages->filter(fn (Package $package): bool => in_array($capability->slug, $package->capabilities, true))->count(),
            'library_counts' => $this->catalog->languages()->mapWithKeys(fn ($language): array => [
                $language->key => $libraries->filter(fn (Library $library): bool => $library->language === $language->key && in_array($capability->slug, $library->capabilities, true))->count(),
            ])->all(),
        ])->all()]);
    }

    public function capability(Request $request, string $slug): JsonResponse
    {
        $language = $this->validatedLanguage($request, required: false);
        $capability = $this->finder->forCapability($slug, $language);

        abort_if($capability === null, 404, "Capability [{$slug}] doesn't exist.");

        return response()->json(['data' => $capability]);
    }

    public function libraries(Request $request): JsonResponse
    {
        $language = $this->validatedLanguage($request, required: false);
        $validated = $request->validate([
            'native' => ['nullable', 'boolean'],
            'capability' => ['nullable', 'string'],
            'include_unlisted' => ['nullable', 'boolean'],
        ]);

        $libraries = ($request->boolean('include_unlisted') ? $this->catalog->libraries() : $this->catalog->listedLibraries())
            ->filter(fn (Library $library): bool => $language === null || $library->language === $language)
            ->filter(fn (Library $library): bool => ! isset($validated['native']) || $library->isNative() === (bool) $validated['native'])
            ->filter(fn (Library $library): bool => ! isset($validated['capability']) || in_array($validated['capability'], $library->capabilities, true))
            ->map(fn (Library $library): array => [...$library->toArray(), 'framework' => $this->catalog->frameworkSupport($library)])
            ->values();

        return response()->json(['data' => $libraries->all()]);
    }

    public function library(string $language, string $path): JsonResponse
    {
        $library = $this->catalog->libraries()->get("{$language}:".strtolower($path))
            ?? $this->catalog->findLibraries($path, $language)->first();

        abort_if($library === null, 404, "No {$language} library at [{$path}].");

        return response()->json(['data' => [...$library->toArray(), 'framework' => $this->catalog->frameworkSupport($library)]]);
    }

    /**
     * Search the package directory, as on /directory.
     */
    public function search(Request $request): JsonResponse
    {
        $language = $this->validatedLanguage($request, required: false);
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'capability' => ['nullable', 'string'],
            'limit' => ['nullable', 'integer', 'between:1,200'],
        ]);

        return response()->json(['data' => $this->finder->search($validated['q'] ?? '', $language, $validated['capability'] ?? null, (int) ($validated['limit'] ?? 60))]);
    }

    /**
     * The best Rust or Go equivalent of a PHP package, or what a Rust/Go library relates to.
     */
    public function resolve(Request $request): JsonResponse
    {
        $language = $this->validatedLanguage($request, required: true);
        $validated = $request->validate([
            'package' => ['required_without:library', 'nullable', 'string', 'max:200'],
            'library' => ['required_without:package', 'nullable', 'string', 'max:300'],
        ]);

        if (isset($validated['package'])) {
            return response()->json(['data' => $this->finder->forPackage($validated['package'], $language)]);
        }

        $libraries = $this->catalog->findLibraries($validated['library']);

        abort_if($libraries->isEmpty(), 404, "No library matches [{$validated['library']}].");

        return response()->json(['data' => $libraries->map(fn (Library $library): array => $library->toArray())->all()]);
    }

    /**
     * A migration plan for a composer.json, sent as the request body or as a "composer" field.
     */
    public function composerPlan(Request $request): JsonResponse
    {
        $language = $this->validatedLanguage($request, required: true);
        $composer = $request->input('composer', $request->except('language'));

        if (is_string($composer)) {
            $composer = json_decode($composer, true);
        }

        abort_unless(is_array($composer) && (isset($composer['require']) || isset($composer['require-dev'])), 422, 'Send a composer.json with a "require" or "require-dev" section.');

        return response()->json(['data' => $this->finder->planComposer($composer, $language)]);
    }

    protected function validatedLanguage(Request $request, bool $required): ?string
    {
        return $request->validate([
            'language' => [$required ? 'required' : 'nullable', 'string', Rule::in($this->catalog->languages()->pluck('key')->all())],
        ])['language'] ?? null;
    }
}
