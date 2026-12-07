<?php

beforeEach(function () {
    config(['ports.data_path' => base_path('tests/Fixtures/catalog')]);
});

test('the directory opens on a search bar with capabilities to browse', function () {
    $this->get(route('directory.index'))
        ->assertOk()
        ->assertSee('Package directory')
        ->assertSee('name="q"', false)
        ->assertSeeInOrder(['Browse by what it does', 'Auth', 'Authentication'])
        ->assertSee(route('directory.index', ['capability' => 'authentication']), false);
});

test('searching by a php package name finds its ports and links back to the port status page', function () {
    $this->get(route('directory.index', ['q' => 'acme/popular', 'language' => 'go']))
        ->assertOk()
        ->assertSee('github.com/someone/popular-go')
        ->assertSee('is a PHP package')
        ->assertSee(route('ports.index', ['q' => 'acme/popular']), false);
});

test('filtering by capability lists its libraries best first with trust labels', function () {
    $this->get(route('directory.index', ['capability' => 'authentication', 'language' => 'go']))
        ->assertOk()
        ->assertSee("Go's framework ships with session login.")
        ->assertSeeInOrder(['github.com/someone/popular-go', 'Official', 'github.com/someone/go-kit/auth', 'Native', 'Verified', 'Wire-compatible:', 'Same users table']);
});

test('a search with no matches says so', function () {
    $this->get(route('directory.index', ['q' => 'teleportation']))
        ->assertOk()
        ->assertSee('No packages match');
});

test('the old capability pages redirect to the directory', function () {
    $this->get('/capabilities')->assertRedirect(route('directory.index'));
    $this->get('/capabilities/authentication?language=go')
        ->assertRedirect(route('directory.index', ['capability' => 'authentication', 'language' => 'go']));
});

test('the real directory renders and finds spatie/laravel-permission ports', function () {
    config(['ports.data_path' => base_path('data')]);

    $this->get(route('directory.index'))->assertOk()->assertSee('Roles and permissions');
    $this->get(route('directory.index', ['q' => 'spatie/laravel-permission', 'language' => 'go']))->assertOk()->assertSee('is a PHP package');
});
