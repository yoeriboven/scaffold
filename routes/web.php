<?php

declare(strict_types=1);

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Teams\AcceptInvitationController;
use App\Http\Controllers\Teams\InviteUserController;
use App\Http\Controllers\Teams\ShowTeamController;
use App\Http\Middleware\AddInvitationToSession;
use App\Http\Middleware\RedirectToPendingInvitation;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified', RedirectToPendingInvitation::class])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    /* Team */
    Route::get('team', ShowTeamController::class);

    Route::post('team/invite', InviteUserController::class);

    // Link user clicks to join the team
    Route::middleware([AddInvitationToSession::class])
        ->get('team/invite/{invitation}', [AcceptInvitationController::class, 'show'])
        ->name('invitation.accept.show');

    // URL of the form to accept the invitation
    Route::post('team/invite/{invitation}', [AcceptInvitationController::class, 'store'])
        ->name('invitation.accept.store');
});

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});
