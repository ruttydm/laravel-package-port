<?php

use App\Mcp\Servers\CatalogServer;
use App\Mcp\Tools\FindEquivalent;
use App\Mcp\Tools\GetCapability;
use App\Mcp\Tools\GetLibrary;
use App\Mcp\Tools\PlanComposerMigration;
use App\Mcp\Tools\SearchCatalog;

beforeEach(function () {
    config(['ports.data_path' => base_path('tests/Fixtures/catalog')]);
});

test('find_equivalent returns the official port first, without internal scores', function () {
    CatalogServer::tool(FindEquivalent::class, ['package' => 'acme/popular', 'language' => 'rust'])
        ->assertOk()
        ->assertStructuredContentPath('best.name', 'popular-rs')
        ->assertStructuredContentPath('best.official', true)
        ->assertStructuredContentPath('options.1.relation', 'similar-to')
        ->assertStructuredContentMissingPath('best.score');
});

test('plan_composer_migration gives a verdict per dependency and rejects bad json', function () {
    CatalogServer::tool(PlanComposerMigration::class, [
        'composer_json' => json_encode(['require' => ['laravel/framework' => '^12.0', 'acme/quiet' => '*']]),
        'language' => 'rust',
    ])
        ->assertOk()
        ->assertStructuredContentPath('dependencies.0.verdict', 'framework')
        ->assertStructuredContentPath('dependencies.1.verdict', 'built-in');

    CatalogServer::tool(PlanComposerMigration::class, ['composer_json' => '{', 'language' => 'rust'])
        ->assertHasErrors(['valid JSON']);
});

test('get_library finds a monorepo subdirectory by its tree url', function () {
    CatalogServer::tool(GetLibrary::class, ['query' => 'https://github.com/someone/go-kit/tree/main/auth'])
        ->assertOk()
        ->assertStructuredContentPath('libraries.0.ref', 'go:github.com/someone/go-kit/auth')
        ->assertStructuredContentPath('libraries.0.native', true);
});

test('search_catalog matches capability aliases, and get_capability lists implementations', function () {
    CatalogServer::tool(SearchCatalog::class, ['query' => 'login'])
        ->assertOk()
        ->assertStructuredContentPath('capabilities.0.slug', 'authentication');

    CatalogServer::tool(GetCapability::class, ['slug' => 'authentication', 'language' => 'go'])
        ->assertOk()
        ->assertStructuredContentPath('php_packages.0.name', 'acme/popular');

    CatalogServer::tool(GetCapability::class, ['slug' => 'nope'])->assertHasErrors();
});

test('the mcp server is served over http', function () {
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
        ->assertOk()
        ->assertJsonFragment(['name' => 'find_equivalent'])
        ->assertJsonFragment(['name' => 'plan_composer_migration']);
});
