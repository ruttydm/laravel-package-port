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
class PlanComposerMigration extends Tool
{
    protected string $name = 'plan_composer_migration';

    protected string $description = 'Plan moving a Laravel PHP app to Rust or Go from its composer.json. Returns one row per require and require-dev dependency with a verdict (ready, in-progress, built-in, not-needed, use-library, framework, similar-only, missing, unknown; use-library names the usual Rust or Go library for a general PHP library), the closest package, up to five options, similar libraries, and gaps, plus a count per verdict.';

    public function __construct(protected EquivalentFinder $finder, protected PortCatalog $catalog) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'composer_json' => $schema->string()->description('The full contents of composer.json.')->required(),
            'language' => $schema->string()->enum($this->catalog->languages()->pluck('key')->all())->description('Target language.')->required(),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'composer_json' => ['required', 'string', 'max:200000'],
            'language' => ['required', 'in:'.$this->catalog->languages()->pluck('key')->join(',')],
        ]);

        $composer = json_decode($validated['composer_json'], true);

        if (! is_array($composer) || (! isset($composer['require']) && ! isset($composer['require-dev']))) {
            return Response::error('composer_json must be valid JSON with a "require" or "require-dev" section.');
        }

        return Response::structured(McpOutput::trim($this->finder->planComposer($composer, $validated['language'])));
    }
}
