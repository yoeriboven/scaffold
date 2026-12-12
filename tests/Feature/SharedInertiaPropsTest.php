<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('only the name and email of the authenticated user are shared', function () {
    $user = User::factory()->create([
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'avatar' => null,
            ]),
        );
});

test('no user is shared with guests', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', null),
        );
});

describe('permissions', function () {
    test('a team admin is allowed to manage the team', function () {
        $admin = User::factory()->create();

        $this
            ->actingAs($admin)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissions', ['manage_team' => true])
            );
    });

    test('a team member is not allowed to manage the team', function () {
        $admin = User::factory()->create();
        $member = User::factory()->memberOf($admin->currentTeam())->create();

        $this
            ->actingAs($member)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissions', ['manage_team' => false])
            );
    });

    test('a guest is not allowed to manage a team', function () {
        $this
            ->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissions', ['manage_team' => false])
            );
    });
});
