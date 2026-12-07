<?php

namespace App\Http\Controllers;

use App\Catalog\Capability;
use App\Catalog\EquivalentFinder;
use App\Catalog\Library;
use App\Catalog\PortCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The package directory: search every Laravel for Rust and Laravel for Go package by name,
 * by the PHP package it replaces, or by what it does.
 */
class DirectoryController extends Controller
{
    public function __construct(
        protected PortCatalog $catalog,
        protected EquivalentFinder $finder,
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'language' => ['nullable', 'string'],
            'capability' => ['nullable', 'string'],
        ]);

        $languages = $this->catalog->languages();
        $language = $languages->firstWhere('key', $validated['language'] ?? null);
        $capability = $this->catalog->capabilities()->get($validated['capability'] ?? '');
        $query = trim($validated['q'] ?? '');
        $libraries = $this->catalog->listedLibraries()
            ->filter(fn (Library $library): bool => $language === null || $library->language === $language->key);

        return view('directory.index', [
            'languages' => $languages,
            'language' => $language,
            'query' => $query,
            'capability' => $capability,
            'results' => $query !== '' || $capability !== null ? $this->finder->search($query, $language?->key, $capability?->slug) : null,
            'areas' => $this->catalog->capabilities()
                ->map(fn (Capability $each): array => [
                    'capability' => $each,
                    'count' => $libraries->filter(fn (Library $library): bool => in_array($each->slug, $library->capabilities, true))->count(),
                ])
                ->sortBy(fn (array $row): string => $row['capability']->area.' '.$row['capability']->name)
                ->groupBy(fn (array $row): string => $row['capability']->area),
            'libraryCount' => $libraries->count(),
            'nativeCount' => $libraries->filter->isNative()->count(),
        ]);
    }
}
