<?php

use App\Catalog\FrameworkVersion;
use App\Catalog\PortManifest;

test('it counts abilities by status and reads the upstream from parity.toml', function () {
    $toml = <<<'TOML'
    schema = 1

    [upstream]
    package = "acme/widget"   # the PHP package
    version = "v2.1.0"

    [fixtures]
    count = 12

    [parity]
    level = "core"
    verified = 2026-12-01

    [[ability]]
    id = "a"
    status = "covered"

    [[ability]]
    id = "b"
    status = "diverged"
    reason = "status = covered in PHP only"

    [[ability]]
    id = "c"
    status = "planned"

    [[ability]]
    id = "d"
    status = "covered"
    TOML;

    expect(PortManifest::parse($toml))->toBe([
        'upstream' => 'acme/widget',
        'upstream_version' => 'v2.1.0',
        'level' => 'core',
        'verified' => '2026-12-01',
        'fixtures' => 12,
        'abilities' => 4,
        'covered' => 2,
        'diverged' => 1,
        'planned' => 1,
    ]);
});

test('a file without abilities or an upstream is not a parity manifest', function () {
    expect(PortManifest::parse("[package]\nname = \"x\"\n"))->toBeNull();
});

test('it reads the framework version from go.mod and Cargo.toml, ignoring comments and sibling crates', function (string $language, string $manifest, ?string $version) {
    expect(PortManifest::frameworkVersion($language, $manifest))->toBe($version);
})->with([
    'go require line' => ['go', "module x\n\nrequire go.laravel.com v0.2.0\n", 'v0.2.0'],
    'go require block' => ['go', "require (\n\tgithub.com/a/b v1.0.0\n\tgo.laravel.com v0.3.1 // indirect\n)\n", 'v0.3.1'],
    'rust renamed package' => ['rust', "[dependencies]\nlaravel = { package = \"laravel-rust\", version = \"0.2\", default-features = false }\n", '0.2'],
    'rust plain' => ['rust', "[dependencies]\nlaravel-rust = \"0.1.4\"\n", '0.1.4'],
    'rust commented out' => ['rust', "# laravel-rust = { version = \"0.2\" }\n", null],
    'rust sibling crate only' => ['rust', "[dependencies]\nlaravel-rust-database-macros = \"0.1\"\n", null],
]);

test('it reads the crate name from the package section only', function () {
    expect(PortManifest::crateName("[workspace]\nmembers = []\n\n[package]\nname = \"spatie-laravel-permission\"\nversion = \"0.1.3\"\n\n[lib]\nname = \"spatie_permission\"\n"))
        ->toBe('spatie-laravel-permission')
        ->and(PortManifest::crateName("[workspace]\nmembers = [\"crates/*\"]\n"))->toBeNull();
});

test('it tells whether a framework requirement includes the latest release line', function (string $language, string $requirement, ?bool $supports) {
    expect(FrameworkVersion::supportsLatest($language, $requirement, $language === 'go' ? 'v0.2.0' : '0.2.0'))->toBe($supports);
})->with([
    'rust open range' => ['rust', '>=0.1.0, <1.0', true],
    'rust caret on the latest line' => ['rust', '0.2', true],
    'rust ahead of the latest patch' => ['rust', '^0.2.1', true],
    'rust older line' => ['rust', '0.1.4', false],
    'rust upper bound below latest' => ['rust', '<0.2', false],
    'rust wildcard' => ['rust', '0.2.*', true],
    'rust unreadable' => ['rust', 'nonsense', null],
    'go same line' => ['go', 'v0.2.3', true],
    'go older line' => ['go', 'v0.1.0', false],
]);

test('it counts the framework releases newer than the newest one a requirement allows', function (string $language, string $requirement, ?int $behind) {
    $releases = $language === 'go' ? ['v0.1.0', 'v0.1.1', 'v0.2.0', 'v0.3.0'] : ['0.1.0', '0.1.1', '0.2.0', '0.3.0'];

    expect(FrameworkVersion::releasesBehind($language, $requirement, $releases))->toBe($behind);
})->with([
    'rust current' => ['rust', '>=0.1.0, <1.0', 0],
    'rust one line behind' => ['rust', '0.2', 1],
    'rust two lines behind' => ['rust', '0.1', 2],
    'rust pinned to an old patch' => ['rust', '=0.1.0', 3],
    'go one behind' => ['go', 'v0.2.0', 1],
    'go two behind' => ['go', 'v0.1.0', 2],
    'unreadable' => ['rust', 'nonsense', null],
]);
