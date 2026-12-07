<?php

namespace App\Http\Controllers;

use App\Catalog\Package;
use App\Catalog\PortCatalog;
use App\Enums\PortStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PortStatusController extends Controller
{
    public function __construct(protected PortCatalog $catalog) {}

    public function index(): View
    {
        $repository = rtrim(config('ports.repository_url'), '/');
        $branch = config('ports.repository_branch');

        return view('ports.index', [
            'catalog' => $this->catalog,
            'languages' => $this->catalog->languages(),
            'packages' => $this->catalog->packages(),
            'capabilities' => $this->catalog->capabilities(),
            'summaries' => $this->catalog->summaries(),
            'topPackageCount' => $this->catalog->topPackages()->count(),
            'statuses' => PortStatus::cases(),
            'statsGeneratedAt' => $this->catalog->statsGeneratedAt(),
            'repositoryUrl' => $repository,
            'editUrl' => fn (Package $package): string => "{$repository}/edit/{$branch}/{$package->dataFile()}",
            'reportPortUrl' => "{$repository}/blob/{$branch}/CONTRIBUTING.md#reporting-a-port",
            'addPackageUrl' => "{$repository}/blob/{$branch}/CONTRIBUTING.md#adding-a-package",
        ]);
    }

    public function json(): JsonResponse
    {
        $languages = $this->catalog->languages();

        return response()->json([
            'generated_at' => $this->catalog->statsGeneratedAt()?->toIso8601String(),
            'top_package_count' => $this->catalog->topPackageCount,
            'languages' => $languages->map->toArray()->all(),
            'packages' => $this->catalog->packages()
                ->map(fn (Package $package, int $index): array => [
                    ...$package->toArray($languages),
                    'top' => $index < $this->catalog->topPackageCount,
                ])
                ->all(),
        ]);
    }
}
