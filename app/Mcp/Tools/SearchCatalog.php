<?php

namespace App\Mcp\Tools;

use App\Catalog\Capability;
use App\Catalog\Library;
use App\Catalog\Package;
use App\Catalog\PortCatalog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class SearchCatalog extends Tool
{
    protected string $name = 'search_catalog';

    protected string $description = 'Search capabilities (needs such as "pdf", "rbac", "activity log"), PHP packages and Rust/Go libraries by text. Returns matching capability slugs, Composer package names with port status per language, and library refs.';

    public function __construct(protected PortCatalog $catalog) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Words to search for.')->required(),
            'language' => $schema->string()->enum($this->catalog->languages()->pluck('key')->all())->description('Only libraries in this language.'),
            'limit' => $schema->integer()->min(1)->max(50)->description('Maximum results per kind. Defaults to 10.'),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'max:200'],
            'language' => ['nullable', 'in:'.$this->catalog->languages()->pluck('key')->join(',')],
            'limit' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $words = collect(preg_split('/\s+/', Str::lower($validated['query'])))->filter()->values();
        $limit = (int) ($validated['limit'] ?? 10);
        $matches = fn (string $haystack): bool => $words->every(fn (string $word): bool => str_contains(Str::lower($haystack), $word));

        return Response::structured([
            'capabilities' => $this->catalog->capabilities()
                ->filter(fn (Capability $capability): bool => $matches(implode(' ', [$capability->slug, $capability->name, $capability->description, ...$capability->aliases])))
                ->take($limit)
                ->map(fn (Capability $capability): array => ['slug' => $capability->slug, 'name' => $capability->name, 'area' => $capability->area])
                ->values()
                ->all(),
            'packages' => $this->catalog->packages()
                ->filter(fn (Package $package): bool => $matches("{$package->name} {$package->description} ".implode(' ', $package->capabilities)))
                ->take($limit)
                ->map(fn (Package $package): array => [
                    'name' => $package->name,
                    'description' => $package->description,
                    'status' => array_map(fn ($port): string => $port->status->value, $package->ports),
                ])
                ->values()
                ->all(),
            'libraries' => $this->catalog->listedLibraries()
                ->filter(fn (Library $library): bool => ($validated['language'] ?? $library->language) === $library->language)
                ->filter(fn (Library $library): bool => $matches(implode(' ', [$library->ref, $library->description ?? '', ...$library->aliases, ...$library->capabilities])))
                ->take($limit)
                ->map(fn (Library $library): array => ['ref' => $library->ref, 'name' => $library->name, 'url' => $library->url, 'native' => $library->isNative()])
                ->values()
                ->all(),
        ]);
    }
}
