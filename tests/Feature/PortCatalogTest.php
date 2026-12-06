<?php

use App\Catalog\Port;
use App\Catalog\PortCatalog;
use App\Enums\PortStatus;
use App\Exceptions\Catalog\InvalidCatalogData;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

function fixtureCatalog(): PortCatalog
{
    return new PortCatalog(base_path('tests/Fixtures/catalog'));
}

/**
 * Copy the fixture catalog somewhere writable and let the test break it.
 *
 * @param  array<string, mixed>  $package
 */
function catalogWithPackage(string $path, array $package): PortCatalog
{
    $directory = storage_path('framework/testing/catalog-'.Str::random(8));
    File::copyDirectory(base_path('tests/Fixtures/catalog'), $directory);
    File::ensureDirectoryExists(dirname("{$directory}/packages/{$path}"));
    File::put("{$directory}/packages/{$path}", json_encode($package));

    return new PortCatalog($directory);
}

afterEach(fn () => File::deleteDirectory(storage_path('framework/testing')));

test('packages are sorted by monthly downloads and merged with stats', function () {
    $packages = fixtureCatalog()->packages();

    expect($packages->pluck('name')->all())->toBe(['acme/popular', 'acme/quiet'])
        ->and($packages->first()->monthlyDownloads)->toBe(900)
        ->and($packages->first()->stars)->toBe(120)
        ->and($packages->first()->firstParty)->toBeTrue()
        ->and($packages->last()->firstParty)->toBeFalse();
});

test('languages missing from a package default to needing a port', function () {
    $catalog = fixtureCatalog();
    [$rust, $go] = $catalog->languages()->all();
    $quiet = $catalog->packages()->firstWhere('name', 'acme/quiet');

    expect($quiet->portFor($rust)->status)->toBe(PortStatus::BuiltIn)
        ->and($quiet->portFor($rust)->notes)->toBe('Rustavel ships with queues.')
        ->and($quiet->portFor($go)->status)->toBe(PortStatus::NeedsPort);
});

test('ports and alternatives are community unless marked official', function () {
    $catalog = fixtureCatalog();
    [$rust, $go] = $catalog->languages()->all();
    $popular = $catalog->packages()->firstWhere('name', 'acme/popular');

    expect($popular->portFor($rust)->official)->toBeTrue()
        ->and($popular->portFor($rust)->label())->toBe('Ported · Official')
        ->and($popular->portFor($rust)->alternatives[0]['official'])->toBeFalse()
        ->and($popular->portFor($go)->official)->toBeFalse()
        ->and($popular->portFor($go)->label())->toBe('In progress · Community')
        ->and($popular->portFor($go)->alternatives[0]['official'])->toBeTrue();
});

test('only ports say who made them', function () {
    $quiet = fixtureCatalog()->packages()->firstWhere('name', 'acme/quiet');
    [$rust, $go] = fixtureCatalog()->languages()->all();

    expect($quiet->portFor($rust)->label())->toBe('Built in')
        ->and($quiet->portFor($go)->label())->toBe('Needs port');
});

test('go module paths are shown without their github.com owner', function () {
    expect(new Port(PortStatus::Ported, name: 'github.com/spatie/laravel-tags-go')->shortName())->toBe('laravel-tags-go')
        ->and(new Port(PortStatus::Ported, name: 'github.com/ozkanozcan/ozsuite-go/laravelgo/slug')->shortName())->toBe('ozsuite-go/laravelgo/slug')
        ->and(new Port(PortStatus::Ported, name: 'spatie/laravel-tags')->shortName())->toBe('spatie/laravel-tags');
});

test('summaries count each status per language', function () {
    [$rust, $go] = fixtureCatalog()->summaries()->all();

    expect($rust['counts'])->toMatchArray(['ported' => 1, 'built-in' => 1, 'needs-port' => 0])
        ->and($rust['percent'])->toBe(100)
        ->and($go['counts'])->toMatchArray(['in-progress' => 1, 'needs-port' => 1])
        ->and($go['covered'])->toBe(0)
        ->and($go['percent'])->toBe(0);
});

test('summaries only count the top packages by monthly downloads', function () {
    $catalog = new PortCatalog(base_path('tests/Fixtures/catalog'), topPackageCount: 1);
    [$rust, $go] = $catalog->summaries()->all();

    expect($catalog->packages())->toHaveCount(2)
        ->and($catalog->topPackages()->pluck('name')->all())->toBe(['acme/popular'])
        ->and($rust['total'])->toBe(1)
        ->and($rust['counts'])->toMatchArray(['ported' => 1, 'built-in' => 0])
        ->and($go['counts'])->toMatchArray(['in-progress' => 1, 'needs-port' => 0]);
});

test('it rejects invalid package files with a helpful message', function (string $path, array $package, string $message) {
    expect(fn () => catalogWithPackage($path, $package)->validate())
        ->toThrow(InvalidCatalogData::class, $message);
})->with([
    'name does not match path' => [
        'acme/wrong.json',
        ['name' => 'acme/other', 'description' => '', 'repository' => 'https://x.test', 'ports' => []],
        'should live at data/packages/acme/other.json',
    ],
    'unknown language' => [
        'acme/new.json',
        ['name' => 'acme/new', 'description' => '', 'repository' => 'https://x.test', 'ports' => ['cobol' => ['status' => 'ported']]],
        'Unknown language [cobol]',
    ],
    'invalid status' => [
        'acme/new.json',
        ['name' => 'acme/new', 'description' => '', 'repository' => 'https://x.test', 'ports' => ['go' => ['status' => 'done']]],
        'needs a "status" of',
    ],
    'ported without a url' => [
        'acme/new.json',
        ['name' => 'acme/new', 'description' => '', 'repository' => 'https://x.test', 'ports' => ['go' => ['status' => 'ported']]],
        'needs a valid "url"',
    ],
    'alternative without a url' => [
        'acme/new.json',
        ['name' => 'acme/new', 'description' => '', 'repository' => 'https://x.test', 'ports' => ['go' => ['status' => 'ported', 'url' => 'https://x.test', 'alternatives' => [['name' => 'other']]]]],
        'alternative #0 needs a "name" and a valid "url"',
    ],
    'official is not a boolean' => [
        'acme/new.json',
        ['name' => 'acme/new', 'description' => '', 'repository' => 'https://x.test', 'ports' => ['go' => ['status' => 'ported', 'url' => 'https://x.test', 'official' => 'yes']]],
        'The go port\'s "official" must be true or false',
    ],
    'alternative official is not a boolean' => [
        'acme/new.json',
        ['name' => 'acme/new', 'description' => '', 'repository' => 'https://x.test', 'ports' => ['go' => ['status' => 'ported', 'url' => 'https://x.test', 'alternatives' => [['name' => 'other', 'url' => 'https://y.test', 'official' => 1]]]]],
        'alternative #0 "official" must be true or false',
    ],
    'missing description' => [
        'acme/new.json',
        ['name' => 'acme/new', 'repository' => 'https://x.test', 'ports' => []],
        '"description" is required',
    ],
]);

test('it rejects malformed json', function () {
    $directory = storage_path('framework/testing/catalog-broken');
    File::copyDirectory(base_path('tests/Fixtures/catalog'), $directory);
    File::put("{$directory}/packages/acme/quiet.json", '{"name": "acme/quiet",');

    expect(fn () => (new PortCatalog($directory))->validate())
        ->toThrow(InvalidCatalogData::class, 'packages/acme/quiet.json]: Invalid JSON');
});
