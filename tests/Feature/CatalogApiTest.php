<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    config(['ports.data_path' => base_path('tests/Fixtures/catalog')]);
});

test('the index lists languages, relation types and counts', function () {
    $this->getJson(route('api.index'))
        ->assertOk()
        ->assertJsonPath('languages.0.key', 'rust')
        ->assertJsonPath('relation_types.0.type', 'port-of')
        ->assertJsonPath('counts.packages', 2)
        ->assertJsonPath('counts.capabilities', 2);
});

test('resolve ranks the official main entry above alternatives', function () {
    $this->getJson(route('api.resolve', ['package' => 'acme/popular', 'language' => 'rust']))
        ->assertOk()
        ->assertJsonPath('data.status', 'ported')
        ->assertJsonPath('data.best.name', 'popular-rs')
        ->assertJsonPath('data.best.official', true)
        ->assertJsonPath('data.options.1.name', 'popular-community')
        ->assertJsonPath('data.options.1.relation', 'similar-to')
        ->assertJsonPath('data.options.2.general_purpose', true);
});

test('resolve puts a verified, wire-compatible native library above an unverified similar one', function () {
    $options = $this->getJson(route('api.resolve', ['package' => 'acme/popular', 'language' => 'go']))
        ->assertOk()
        ->json('data.options');

    // The in-progress community main entry stays first; the official SDK alternative beats the native library.
    expect(array_column($options, 'name'))->toBe(['github.com/someone/popular-go', 'popular-go-sdk', 'github.com/someone/go-kit/auth'])
        ->and($options[2]['verified'][0]['by'])->toBe('Reviewer')
        ->and($options[2]['wire_compatible'])->toBe('Same users table');
});

test('resolve reports built-in notes from capabilities and suggests similar libraries for untracked packages', function () {
    $this->getJson(route('api.resolve', ['package' => 'someone/laravel-login', 'language' => 'go']))
        ->assertOk()
        ->assertJsonPath('data.tracked', false)
        ->assertJsonPath('data.capabilities', ['authentication'])
        ->assertJsonPath('data.built_in', "Go's framework ships with session login.")
        ->assertJsonPath('data.also_consider.0.name', 'github.com/someone/popular-go')
        ->assertJsonPath('data.also_consider.2.name', 'github.com/someone/go-kit/auth');
});

test('libraries are found by monorepo tree url and filtered by native', function () {
    $this->getJson(route('api.resolve', ['library' => 'https://github.com/someone/go-kit/tree/main/auth', 'language' => 'go']))
        ->assertOk()
        ->assertJsonPath('data.0.ref', 'go:github.com/someone/go-kit/auth')
        ->assertJsonPath('data.0.native', true);

    $native = $this->getJson(route('api.libraries.index', ['language' => 'go', 'native' => 1]))->assertOk()->json('data');

    expect(array_column($native, 'ref'))->toContain('go:github.com/someone/go-kit/auth')
        ->not->toContain('go:github.com/someone/popular-go');
});

test('a capability lists php packages and libraries per language', function () {
    $this->getJson(route('api.capabilities.show', ['slug' => 'authentication', 'language' => 'go']))
        ->assertOk()
        ->assertJsonPath('data.php_packages.0.name', 'acme/popular')
        ->assertJsonPath('data.php_packages.0.statuses.go', 'in-progress')
        ->assertJsonMissingPath('data.libraries.rust');

    $this->getJson(route('api.capabilities.show', ['slug' => 'nope']))->assertNotFound();
});

test('the composer plan gives a verdict for every dependency', function () {
    $plan = $this->postJson(route('api.composer-plan', ['language' => 'rust']), [
        'require' => ['php' => '^8.3', 'laravel/framework' => '^12.0', 'acme/popular' => '^1.0', 'acme/quiet' => '^2.0', 'vendor/mystery' => '*'],
        'require-dev' => ['acme/popular' => '*', 'fakerphp/faker' => '*', 'tightenco/duster' => '*', 'league/commonmark' => '*'],
    ])->assertOk()->json('data');

    expect(array_column($plan['dependencies'], 'verdict', 'package'))->toBe([
        'php' => 'framework',
        'laravel/framework' => 'framework',
        'acme/popular' => 'ready',
        'acme/quiet' => 'built-in',
        'vendor/mystery' => 'unknown',
        'fakerphp/faker' => 'built-in',
        'tightenco/duster' => 'not-needed',
        'league/commonmark' => 'use-library',
    ])->and($plan['summary'])->toBe(['framework' => 2, 'ready' => 1, 'built-in' => 2, 'unknown' => 1, 'not-needed' => 1, 'use-library' => 1])
        ->and($plan['dependencies'][7]['best'])->toMatchArray(['name' => 'comrak', 'url' => 'https://github.com/kivikakk/comrak'])
        ->and($plan['dependencies'][6])->toMatchArray(['kind' => 'common', 'notes' => 'Run cargo fmt and cargo clippy.', 'also_consider' => []]);
});

test('the api rejects unknown languages and empty composer files', function () {
    $this->getJson(route('api.resolve', ['package' => 'acme/popular', 'language' => 'cobol']))->assertUnprocessable();
    $this->postJson(route('api.composer-plan', ['language' => 'go']), ['name' => 'x'])->assertUnprocessable();
    $this->getJson(route('api.packages.show', ['vendor' => 'acme', 'package' => 'missing']))->assertNotFound();
});

test('options say whether they build against the latest framework release, and lagging ones are noted as gaps', function () {
    $data = $this->getJson(route('api.resolve', ['package' => 'acme/popular', 'language' => 'go']))->assertOk()->json('data');
    $byName = collect($data['options'])->keyBy('name');

    expect($byName['github.com/someone/go-kit/auth']['framework'])->toMatchArray(['latest' => 'v0.2.0', 'requirement' => 'v0.2.0', 'supports_latest' => true])
        ->and($byName['github.com/someone/popular-go']['framework']['supports_latest'])->toBeFalse()
        ->and($data['gaps'])->toContain('Built against the framework at v0.1.0; the latest release is v0.2.0.');
});

test('a library two or more framework releases behind ranks below current ones', function () {
    $directory = storage_path('framework/testing/catalog-behind');
    File::copyDirectory(base_path('tests/Fixtures/catalog'), $directory);
    File::put("{$directory}/library-stats.json", json_encode([
        'frameworks' => ['rust' => '0.3.0'],
        'framework_releases' => ['rust' => ['0.1.0', '0.1.1', '0.2.0', '0.3.0']],
        'libraries' => [
            'rust:github.com/someone/popular-community' => ['framework_version' => '0.1'],
            'rust:github.com/other/auth-crate' => ['framework_version' => '0.2'],
        ],
    ]));
    config(['ports.data_path' => $directory]);

    $options = $this->getJson(route('api.resolve', ['package' => 'acme/popular', 'language' => 'rust']))->assertOk()->json('data.options');

    expect(array_column($options, 'name'))->toBe(['popular-rs', 'auth-crate', 'popular-community'])
        ->and($options[2]['framework']['releases_behind'])->toBe(2)
        ->and($options[1]['framework']['releases_behind'])->toBe(1);

    File::deleteDirectory(storage_path('framework/testing'));
});

test('libraries only in data/libraries are hidden until they have a tagged release', function () {
    $refs = array_column($this->getJson(route('api.libraries.index', ['language' => 'rust']))->assertOk()->json('data'), 'ref');
    $all = array_column($this->getJson(route('api.libraries.index', ['language' => 'rust', 'include_unlisted' => 1]))->json('data'), 'ref');

    expect($refs)->not->toContain('rust:github.com/someone/unreleased-auth')
        ->and($all)->toContain('rust:github.com/someone/unreleased-auth');

    $this->getJson(route('api.resolve', ['library' => 'unreleased-auth', 'language' => 'rust']))
        ->assertOk()
        ->assertJsonPath('data.0.listed', false);
});

test('search finds libraries by the php package they replace', function () {
    $this->getJson(route('api.search', ['q' => 'acme/popular', 'language' => 'go']))
        ->assertOk()
        ->assertJsonPath('data.libraries.0.name', 'github.com/someone/popular-go')
        ->assertJsonPath('data.packages.0.name', 'acme/popular');
});

test('the agents page explains how to connect the mcp server and lists its tools and api endpoints', function () {
    $this->get(route('agents'))
        ->assertOk()
        ->assertSee(url('/mcp'))
        ->assertSee(['find_equivalent', 'plan_composer_migration'])
        ->assertSee(route('api.resolve', ['package' => 'spatie/laravel-permission', 'language' => 'go']));
});
