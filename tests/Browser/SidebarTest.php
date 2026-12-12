<?php

declare(strict_types=1);

use App\Http\Controllers\Teams\ShowTeamController;
use App\Models\User;

test('a team admin sees the team link in the sidebar', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin);

    visit(route('dashboard'))
        ->click('@sidebar-team-link')
        ->assertUrlIs(action(ShowTeamController::class))
        ->assertNoJavaScriptErrors();
});

test('a team member does not see the team link in the sidebar', function () {
    $admin = User::factory()->create();
    $member = User::factory()->memberOf($admin->currentTeam())->create();

    $this->actingAs($member);

    visit(route('dashboard'))
        ->assertSee('Dashboard')
        ->assertNotPresent('@sidebar-team-link')
        ->assertNoJavaScriptErrors();
});
