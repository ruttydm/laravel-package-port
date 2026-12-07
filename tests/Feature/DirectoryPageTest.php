<?php

beforeEach(function () {
    config(['ports.data_path' => base_path('tests/Fixtures/catalog')]);
});

test('the capability index groups capabilities by area for the chosen language', function () {
    $this->get(route('capabilities.index', ['language' => 'go']))
        ->assertOk()
        ->assertSee('What exists for Go')
        ->assertSeeInOrder(['Auth', 'Authentication', 'Built in', 'Infrastructure', 'Queues', 'None yet']);
});

test('a capability lists its libraries best first with trust labels, and its php packages', function () {
    $this->get(route('capabilities.show', ['slug' => 'authentication', 'language' => 'go']))
        ->assertOk()
        ->assertSee("Go's framework ships with session login.")
        ->assertSeeInOrder(['github.com/someone/popular-go', 'popular-go-sdk', 'Official', 'github.com/someone/go-kit/auth', 'Native', 'Verified', 'Wire-compatible:', 'Same users table'])
        ->assertSeeInOrder(['PHP packages for this', 'acme/popular', 'In progress']);
});

test('unknown languages fall back to the first one and unknown capabilities are not found', function () {
    $this->get(route('capabilities.show', ['slug' => 'authentication', 'language' => 'cobol']))
        ->assertOk()
        ->assertSee('Rust packages');

    $this->get(route('capabilities.show', 'teleportation'))->assertNotFound();
});

test('the real capabilities render', function () {
    config(['ports.data_path' => base_path('data')]);

    $this->get(route('capabilities.index'))->assertOk()->assertSee('Roles and permissions');
    $this->get(route('capabilities.show', ['slug' => 'roles-and-permissions', 'language' => 'go']))->assertOk()->assertSee('spatie/laravel-permission');
});
