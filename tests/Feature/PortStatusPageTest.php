<?php

beforeEach(function () {
    config([
        'ports.data_path' => base_path('tests/Fixtures/catalog'),
        'ports.repository_url' => 'https://github.com/acme/ports',
        'ports.repository_branch' => 'main',
    ]);
});

test('the status page lists every package with a column per language', function () {
    $this->get(route('ports.index'))
        ->assertOk()
        ->assertSeeInOrder(['Rust', 'Go', 'acme/popular', 'acme/quiet'])
        ->assertSee('Rustavel')
        ->assertSee('https://github.com/acme/popular-rs')
        ->assertSee('popular-rs')
        ->assertSee('https://github.com/someone/popular-community')
        ->assertSeeInOrder(['auth-crate', '(general-purpose)'])
        ->assertSee('Rustavel ships with queues.')
        ->assertSee('Needs port')
        ->assertSee('https://github.com/acme/ports/edit/main/data/packages/acme/popular.json');
});

test('the status page tells official ports from community ports', function () {
    $this->get(route('ports.index'))
        ->assertOk()
        ->assertSeeInOrder(['Ported', 'Official', 'popular-community', 'In progress', 'Community', 'popular-go-sdk', 'Official']);
});

test('the status page shows progress per language', function () {
    $this->get(route('ports.index'))
        ->assertOk()
        ->assertSee('100%')
        ->assertSee('2 of the top 2 covered')
        ->assertSee('0 of the top 2 covered')
        ->assertDontSee('End of the top');
});

test('packages outside the top still list, below a divider, without counting toward coverage', function () {
    config(['ports.top_package_count' => 1]);

    $this->get(route('ports.index'))
        ->assertOk()
        ->assertSee('1 of the top 1 covered')
        ->assertSeeInOrder(['acme/popular', 'End of the top 1.', 'acme/quiet'])
        ->assertSee('Showing <span data-visible-count>2</span> of 2 packages', escape: false);

    $this->getJson(route('ports.json'))
        ->assertJsonPath('top_package_count', 1)
        ->assertJsonPath('packages.0.top', true)
        ->assertJsonPath('packages.1.name', 'acme/quiet')
        ->assertJsonPath('packages.1.top', false);
});

test('the json endpoint exposes the full catalog', function () {
    $this->getJson(route('ports.json'))
        ->assertOk()
        ->assertJsonPath('generated_at', '2026-11-01T00:00:00+00:00')
        ->assertJsonPath('languages.0.key', 'rust')
        ->assertJsonPath('packages.0.name', 'acme/popular')
        ->assertJsonPath('packages.0.downloads.monthly', 900)
        ->assertJsonPath('packages.0.ports.rust.status', 'ported')
        ->assertJsonPath('packages.0.ports.rust.official', true)
        ->assertJsonPath('packages.0.ports.rust.alternatives.0.name', 'popular-community')
        ->assertJsonPath('packages.0.ports.rust.alternatives.0.official', false)
        ->assertJsonPath('packages.0.ports.go.official', false)
        ->assertJsonPath('packages.0.ports.go.alternatives.0.official', true)
        ->assertJsonPath('packages.1.ports.rust.official', false)
        ->assertJsonPath('packages.1.ports.go.status', 'needs-port');
});

test('the real catalog renders', function () {
    config(['ports.data_path' => base_path('data')]);

    $this->get(route('ports.index'))
        ->assertOk()
        ->assertSee('laravel/horizon');
});

test('expanded rows link to the capabilities of a package', function () {
    $this->get(route('ports.index'))
        ->assertOk()
        ->assertSee(route('directory.index', ['capability' => 'authentication']), false)
        ->assertSee('Authentication');
});
