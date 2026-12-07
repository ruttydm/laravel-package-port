<?php

namespace App\Mcp\Tools;

use App\Catalog\EquivalentFinder;
use App\Catalog\PortCatalog;
use App\Mcp\McpOutput;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class GetCapability extends Tool
{
    protected string $name = 'get_capability';

    protected string $description = 'Everything that meets one need, such as "roles-and-permissions" or "pdf-generation": the PHP packages that provide it with their port status, and every Rust or Go library for it, ranked, including native libraries with no PHP original. Use search_catalog to find the slug.';

    public function __construct(protected EquivalentFinder $finder, protected PortCatalog $catalog) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->description('Capability slug, e.g. "activity-log".')->required(),
            'language' => $schema->string()->enum($this->catalog->languages()->pluck('key')->all())->description('Only this language. Leave out for all.'),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:100'],
            'language' => ['nullable', 'in:'.$this->catalog->languages()->pluck('key')->join(',')],
        ]);

        $capability = $this->finder->forCapability($validated['slug'], $validated['language'] ?? null);

        if ($capability === null) {
            return Response::error("No capability [{$validated['slug']}]. Use search_catalog to find one.");
        }

        return Response::structured(McpOutput::trim($capability));
    }
}
