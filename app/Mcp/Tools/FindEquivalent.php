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
class FindEquivalent extends Tool
{
    protected string $name = 'find_equivalent';

    protected string $description = 'Find the Rust or Go equivalent of a Laravel PHP package, such as the Go equivalent of spatie/laravel-permission. Returns the port status, the best option, every related library ranked best first (with relation, official, verified and native flags), similar libraries for the same capability, built-in framework notes, and known gaps. Works for packages not on the list by matching capability keywords in the name.';

    public function __construct(protected EquivalentFinder $finder, protected PortCatalog $catalog) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'package' => $schema->string()->description('Composer package name, e.g. "spatie/laravel-permission".')->required(),
            'language' => $schema->string()->enum($this->catalog->languages()->pluck('key')->all())->description('Target language.')->required(),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'package' => ['required', 'string', 'max:200'],
            'language' => ['required', 'in:'.$this->catalog->languages()->pluck('key')->join(',')],
        ]);

        return Response::structured(McpOutput::trim($this->finder->forPackage($validated['package'], $validated['language'])));
    }
}
