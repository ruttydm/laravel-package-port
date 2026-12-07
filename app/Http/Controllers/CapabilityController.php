<?php

namespace App\Http\Controllers;

use App\Catalog\Capability;
use App\Catalog\EquivalentFinder;
use App\Catalog\Language;
use App\Catalog\Library;
use App\Catalog\Package;
use App\Catalog\PortCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The "understand your options" view: what exists in Rust or Go for each need.
 */
class CapabilityController extends Controller
{
    public function __construct(
        protected PortCatalog $catalog,
        protected EquivalentFinder $finder,
    ) {}

    public function index(Request $request): View
    {
        $language = $this->language($request);
        $libraries = $this->catalog->libraries()->filter(fn (Library $library): bool => $library->language === $language->key);
        $packages = $this->catalog->packages();

        $capabilities = $this->catalog->capabilities()
            ->map(fn (Capability $capability): array => [
                'capability' => $capability,
                'libraries' => $libraries->filter(fn (Library $library): bool => in_array($capability->slug, $library->capabilities, true))->count(),
                'native' => $libraries->filter(fn (Library $library): bool => $library->isNative() && in_array($capability->slug, $library->capabilities, true))->count(),
                'packages' => $packages->filter(fn (Package $package): bool => in_array($capability->slug, $package->capabilities, true))->count(),
                'built_in' => $capability->builtIn[$language->key] ?? null,
            ])
            ->sortBy(fn (array $row): string => $row['capability']->area.' '.$row['capability']->name)
            ->groupBy(fn (array $row): string => $row['capability']->area);

        return view('capabilities.index', [
            'language' => $language,
            'languages' => $this->catalog->languages(),
            'areas' => $capabilities,
            'nativeCount' => $libraries->filter->isNative()->count(),
            'libraryCount' => $libraries->count(),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $language = $this->language($request);
        $capability = $this->finder->forCapability($slug, $language->key);

        abort_if($capability === null, 404);

        return view('capabilities.show', [
            'language' => $language,
            'languages' => $this->catalog->languages(),
            'capability' => $capability,
            'options' => $capability['libraries'][$language->key],
            'burstThreshold' => EquivalentFinder::BURST_THRESHOLD,
        ]);
    }

    protected function language(Request $request): Language
    {
        $languages = $this->catalog->languages();

        return $languages->firstWhere('key', $request->query('language')) ?? $languages->first();
    }
}
