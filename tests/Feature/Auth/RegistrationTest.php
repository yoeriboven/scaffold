<?php

declare(strict_types=1);

use App\Domains\Teams\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('registration screen shows the team a guest was invited to', function () {
    $invitation = Invitation::factory()->create();
    $invitation->team->update(['name' => 'Acme']);

    $this
        ->withSession(['invitation' => $invitation->public_id])
        ->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('invitedTeamName', 'Acme'));
});

test('registration screen shows no invitation when the guest has none', function () {
    $this
        ->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('invitedTeamName', null));
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::firstWhere('email', 'test@example.com');

    expect($user->name)->toBe('Test User');
    expect(Hash::check('password', $user->password))->toBeTrue();

    $this->assertAuthenticatedAs($user);
});
