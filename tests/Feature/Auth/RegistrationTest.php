<?php

use App\Models\Role;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
    $cashierRole = Role::where('name', 'Cashier')->firstOrFail();

    $this->assertDatabaseHas('users', [
        'email' => 'test@example.com',
        'is_active' => true,
        'role_id' => $cashierRole->id,
    ]);
});
