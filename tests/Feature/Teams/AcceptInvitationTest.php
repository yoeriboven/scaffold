<?php

declare(strict_types=1);

use App\Domains\Teams\Models\Invitation;
use App\Http\Controllers\Teams\AcceptInvitationController;
use App\Models\User;
use App\Support\Flash\FlashLevel;
use Inertia\Testing\AssertableInertia as Assert;

describe('show', function () {
    test('a logged in user sees the invitation with the team name', function () {
        $invitation = Invitation::factory()->create(['email' => 'invitee@example.com']);

        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->get(action([AcceptInvitationController::class, 'show'], $invitation))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('onboarding/AcceptInvitation')
                ->where('invitationId', $invitation->public_id)
                ->where('teamName', $invitation->team->name)
                ->where('isAlreadyMember', false)
            );
    });

    test('viewing the invitation clears the pending invitation from the session', function () {
        $invitation = Invitation::factory()->create();
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->get(action([AcceptInvitationController::class, 'show'], $invitation))
            ->assertOk()
            ->assertSessionMissing('invitation');
    });

    test('a guest is sent to the login page and the invitation is remembered in the session', function () {
        $invitation = Invitation::factory()->create();

        $this
            ->get(action([AcceptInvitationController::class, 'show'], $invitation))
            ->assertRedirect(route('login'))
            ->assertSessionHas('invitation', $invitation->public_id);
    });

    test('a user who is already in the team is told they are already a member', function () {
        $invitation = Invitation::factory()->create();
        $user = User::factory()->memberOf($invitation->team)->create();

        $this
            ->actingAs($user)
            ->withSession(['invitation' => $invitation->public_id])
            ->get(action([AcceptInvitationController::class, 'show'], $invitation))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('onboarding/AcceptInvitation')
                ->where('isAlreadyMember', true)
            )
            ->assertSessionMissing('invitation');
    });

    test('a guest who logs in after opening the invitation is sent back to it', function () {
        $invitation = Invitation::factory()->create();
        $user = User::factory()->create();
        $showUrl = action([AcceptInvitationController::class, 'show'], $invitation);

        $this->get($showUrl)->assertRedirect(route('login'));

        $this
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($showUrl);
    });

    test('an unknown invitation returns 404', function () {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->get(action([AcceptInvitationController::class, 'show'], 'unknown1'))
            ->assertNotFound();
    });
});

describe('store', function () {
    test('accepting an invitation joins the team as a member and removes the invitation', function () {
        $invitation = Invitation::factory()->create(['email' => 'invitee@example.com']);
        $user = User::factory()->create(['email' => 'invitee@example.com']);

        $this
            ->actingAs($user)
            ->post(action([AcceptInvitationController::class, 'store'], $invitation))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('team_user', [
            'team_id' => $invitation->team_id,
            'user_id' => $user->id,
            'role' => 'member',
        ]);

        $this->assertModelMissing($invitation);
    });

    test('a user who is already in the team cannot accept the invitation again', function () {
        $invitation = Invitation::factory()->create();
        $user = User::factory()->memberOf($invitation->team)->create();
        $showUrl = action([AcceptInvitationController::class, 'show'], $invitation);

        $this
            ->actingAs($user)
            ->asInertia()
            ->from($showUrl)
            ->post(action([AcceptInvitationController::class, 'store'], $invitation))
            ->assertRedirect($showUrl)
            ->assertToast('You are already a member of this team.', FlashLevel::ERROR);

        expect($user->teams()->whereKey($invitation->team_id)->count())->toBe(1);
        $this->assertModelExists($invitation);
    });

    test('a guest cannot accept an invitation', function () {
        $invitation = Invitation::factory()->create();

        $this
            ->post(action([AcceptInvitationController::class, 'store'], $invitation))
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('team_user', ['team_id' => $invitation->team_id]);
        $this->assertModelExists($invitation);
    });

    test('accepting an unknown invitation returns 404', function () {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->post(action([AcceptInvitationController::class, 'store'], 'unknown1'))
            ->assertNotFound();
    });
});
