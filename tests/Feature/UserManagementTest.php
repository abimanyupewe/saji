<?php

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('owner can view users', function () {
    User::factory()->owner()->create();

    $this->actingAs(User::factory()->owner()->create())
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Users/Index')->has('users.data', 2));
});

test('owner can create a user with a role and branches', function () {
    $owner = User::factory()->owner()->create();
    $branch = Branch::factory()->create();
    $role = Role::firstOrCreate(['name' => 'Admin']);

    $this->actingAs($owner)
        ->post(route('users.store'), [
            'name' => 'Admin Baru',
            'email' => 'Admin@Example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role_id' => $role->id,
            'branch_ids' => [$branch->id],
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $user = User::where('email', 'admin@example.com')->firstOrFail();

    expect($user->role_id)->toBe($role->id)
        ->and($user->branches->pluck('id')->all())->toBe([$branch->id])
        ->and(Hash::check('password', $user->password))->toBeTrue();
});

test('owner can update a user without changing the password', function () {
    $owner = User::factory()->owner()->create();
    $user = User::factory()->cashier()->create();
    $originalPassword = $user->password;

    $this->actingAs($owner)
        ->patch(route('users.update', $user), [
            'name' => 'Nama Baru',
            'is_active' => false,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('users.edit', $user));

    $user->refresh();

    expect($user->name)->toBe('Nama Baru')
        ->and($user->is_active)->toBeFalse()
        ->and($user->password)->toBe($originalPassword);
});

test('user role must exist', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->post(route('users.store'), [
            'name' => 'Pengguna',
            'email' => 'user@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role_id' => 999,
        ])
        ->assertSessionHasErrors('role_id');
});

test('non owners cannot manage users', function (string $role) {
    $user = User::factory()->withRole($role)->create();
    $target = User::factory()->cashier()->create();

    $this->actingAs($user)->get(route('users.index'))->assertForbidden();
    $this->actingAs($user)->get(route('users.create'))->assertForbidden();
    $this->actingAs($user)->patch(route('users.update', $target), ['name' => 'Baru'])->assertForbidden();
})->with(['Admin', 'Cashier']);
