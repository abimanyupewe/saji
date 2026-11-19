<?php

use App\Models\Branch;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('owner can view branches', function () {
    $owner = User::factory()->owner()->create();
    Branch::factory()->count(2)->create();

    $this->actingAs($owner)
        ->get(route('branches.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Branches/Index')
            ->has('branches.data', 2));
});

test('owner can create a branch', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->post(route('branches.store'), [
            'name' => 'Cabang Utama',
            'address' => 'Jl. Merdeka 1',
            'phone' => '021-123456',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $this->assertDatabaseHas('branches', [
        'name' => 'Cabang Utama',
        'address' => 'Jl. Merdeka 1',
        'phone' => '021-123456',
        'is_active' => true,
    ]);
});

test('owner can deactivate a branch', function () {
    $owner = User::factory()->owner()->create();
    $branch = Branch::factory()->create(['is_active' => true]);

    $this->actingAs($owner)
        ->patch(route('branches.update', $branch), ['is_active' => false])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('branches.edit', $branch));

    expect($branch->refresh()->is_active)->toBeFalse();
});

test('branch name is required', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->post(route('branches.store'), [])
        ->assertSessionHasErrors('name');
});

test('non owners cannot manage branches', function (string $role) {
    $user = User::factory()->withRole($role)->create();
    $branch = Branch::factory()->create();

    $this->actingAs($user)->get(route('branches.index'))->assertForbidden();
    $this->actingAs($user)->post(route('branches.store'), ['name' => 'Cabang'])->assertForbidden();
    $this->actingAs($user)->patch(route('branches.update', $branch), ['name' => 'Cabang'])->assertForbidden();
})->with(['Admin', 'Cashier']);
