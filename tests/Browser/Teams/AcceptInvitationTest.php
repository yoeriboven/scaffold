<?php

declare(strict_types=1);

use App\Domains\Teams\Models\Invitation;
use App\Http\Controllers\Teams\AcceptInvitationController;
use App\Models\User;

test('an unregistered user can accept an invitation through the link in their mailbox', function () {
    $invitation = Invitation::factory()->create(['email' => 'invitee@example.com']);

    visit($invitation->url())
        ->assertUrlIs(route('login'))
        ->assertSee('Log in to join '.$invitation->team->name)
        ->click('Sign up')
        ->assertUrlIs(route('register'))
        ->assertSee('Create an account to join '.$invitation->team->name)
        ->fill('name', 'Invitee')
        ->fill('email', 'invitee@example.com')
        ->fill('password', 'password')
        ->fill('password_confirmation', 'password')
        ->click('Create account')
        ->assertUrlIs(action([AcceptInvitationController::class, 'show'], $invitation))
        ->assertSee('You have been invited to join this team.')
        ->assertSee($invitation->team->name)
        ->click('Accept invitation')
        ->assertUrlIs(route('dashboard'));

    $user = User::firstWhere('email', 'invitee@example.com');

    expect($user)->not->toBeNull();

    $this->assertDatabaseHas('team_user', [
        'team_id' => $invitation->team_id,
        'user_id' => $user->id,
        'role' => 'member',
    ]);

    $this->assertModelMissing($invitation);
});

test('a registered user can accept an invitation through the link in their mailbox', function () {
    $invitation = Invitation::factory()->create(['email' => 'invitee@example.com']);
    $user = User::factory()->create(['email' => 'invitee@example.com']);

    // A guest is sent to login first; the invitation is remembered server-side.
    visit($invitation->url())
        ->assertUrlIs(route('login'))
        ->assertSee('Log in to join '.$invitation->team->name)
        ->fill('email', 'invitee@example.com')
        ->fill('password', 'password')
        ->click('Log in')
        ->assertUrlIs(action([AcceptInvitationController::class, 'show'], $invitation))
        ->assertSee('You have been invited to join this team.')
        ->assertSee($invitation->team->name)
        ->click('Accept invitation')
        ->assertUrlIs(route('dashboard'));

    $this->assertDatabaseHas('team_user', [
        'team_id' => $invitation->team_id,
        'user_id' => $user->id,
        'role' => 'member',
    ]);

    $this->assertModelMissing($invitation);
});

test('a logged in user can accept an invitation through the link in their mailbox', function () {
    $invitation = Invitation::factory()->create(['email' => 'invitee@example.com']);
    $user = User::factory()->create(['email' => 'invitee@example.com']);

    $this->actingAs($user);

    // Already authenticated, so the link lands directly on the accept screen.
    visit($invitation->url())
        ->assertSee('You have been invited to join this team.')
        ->assertSee($invitation->team->name)
        ->click('Accept invitation')
        ->assertUrlIs(route('dashboard'));

    $this->assertDatabaseHas('team_user', [
        'team_id' => $invitation->team_id,
        'user_id' => $user->id,
        'role' => 'member',
    ]);

    $this->assertModelMissing($invitation);
});

test('a team member who opens an invitation to their own team is told so and can go to the dashboard', function () {
    $invitation = Invitation::factory()->create();
    $member = User::factory()->memberOf($invitation->team)->create();

    $this->actingAs($member);

    visit($invitation->url())
        ->assertSee('You are already a member of')
        ->assertSee($invitation->team->name)
        ->assertNotPresent('button[type=submit]')
        ->click('Go to dashboard')
        ->assertUrlIs(route('dashboard'))
        ->assertNoJavaScriptErrors();

    expect($member->teams()->whereKey($invitation->team_id)->count())->toBe(1);
});
