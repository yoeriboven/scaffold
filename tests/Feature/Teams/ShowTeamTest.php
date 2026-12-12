<?php

declare(strict_types=1);

use App\Domains\Teams\Enum\TeamRole;
use App\Domains\Teams\Models\Invitation;
use App\Http\Controllers\Teams\ShowTeamController;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a team admin sees the members of their team with their roles', function () {
    $admin = User::factory()->create(['name' => 'Ada Admin', 'email' => 'ada@example.com']);

    User::factory()
        ->memberOf($admin->currentTeam())
        ->create(['name' => 'Max Member', 'email' => 'max@example.com']);

    $this
        ->actingAs($admin)
        ->get(action(ShowTeamController::class))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teams/Index')
            ->has('team.members', 2)
            ->where('team.members.0', [
                'name' => 'Ada Admin',
                'email' => 'ada@example.com',
                'role' => 'Admin',
            ])
            ->where('team.members.1', [
                'name' => 'Max Member',
                'email' => 'max@example.com',
                'role' => 'Member',
            ])
        );
});

test('a team admin sees the pending invitations of their team', function () {
    $admin = User::factory()->create();

    Invitation::factory()
        ->for($admin->currentTeam())
        ->create(['email' => 'invitee@example.com']);

    $this
        ->actingAs($admin)
        ->get(action(ShowTeamController::class))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teams/Index')
            ->where('team.invitations', [
                ['email' => 'invitee@example.com', 'role' => 'Member'],
            ])
        );
});

test('members and invitations of other teams are not shown', function () {
    $admin = User::factory()->create();
    $otherAdmin = User::factory()->create(['email' => 'other-admin@example.com']);

    User::factory()
        ->memberOf($otherAdmin->currentTeam())
        ->create(['email' => 'other-member@example.com']);

    Invitation::factory()
        ->for($otherAdmin->currentTeam())
        ->create(['email' => 'other-invitee@example.com']);

    $this
        ->actingAs($admin)
        ->get(action(ShowTeamController::class))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('team.members', 1)
            ->where('team.members.0.email', $admin->email)
            ->has('team.invitations', 0)
        );
});

describe('authorization', function () {
    test('a team member without the manage team permission cannot view the team page', function () {
        $admin = User::factory()->create();
        $member = User::factory()->memberOf($admin->currentTeam(), TeamRole::MEMBER)->create();

        $this
            ->actingAs($member)
            ->get(action(ShowTeamController::class))
            ->assertForbidden();
    });

    test('guests are redirected to the login page', function () {
        $this
            ->get(action(ShowTeamController::class))
            ->assertRedirect(route('login'));
    });
});
