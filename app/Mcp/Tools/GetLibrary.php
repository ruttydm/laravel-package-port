<?php

namespace App\Mcp\Tools;

use App\Catalog\Library;
use App\Catalog\PortCatalog;
use App\Mcp\McpOutput;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class GetLibrary extends Tool
{
    protected string $name = 'get_library';

    protected string $description = 'Look up a Rust or Go library by repository URL (including monorepo /tree/ paths), crate name, Go module path or ref. Returns what it relates to (port of, similar to, add-on of, wire-compatible with, depends on), its capabilities, whether it is native, official or verified, and release stats when known.';

    public function __construct(protected PortCatalog $catalog) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('URL, crate name, Go module path, or ref such as "go:github.com/owner/repo".')->required(),
            'language' => $schema->string()->enum($this->catalog->languages()->pluck('key')->all())->description('Only this language.'),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'max:300'],
            'language' => ['nullable', 'in:'.$this->catalog->languages()->pluck('key')->join(',')],
        ]);

        $libraries = $this->catalog->findLibraries($validated['query'], $validated['language'] ?? null);

        if ($libraries->isEmpty()) {
            return Response::error("No library matches [{$validated['query']}]. It may not be listed yet.");
        }

        return Response::structured(['libraries' => McpOutput::trim($libraries->map(fn (Library $library): array => $library->toArray())->all())]);
    }
}
