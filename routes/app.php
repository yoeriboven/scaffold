<?php

declare(strict_types=1);

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Teams\AcceptInvitationController;
use App\Http\Controllers\Teams\InviteUserController;
use App\Http\Controllers\Teams\ShowTeamController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

// Link user clicks to join the team. Guests are sent to log in or register first.
// Not behind `verified`: see the note at Features::emailVerification() in config/fortify.php.
Route::get('app/team/invite/{invitation}', [AcceptInvitationController::class, 'show'])
    ->name('invitation.accept.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('app/dashboard', 'Dashboard')->name('dashboard');

    /* Team */
    Route::get('app/team', ShowTeamController::class);

    Route::post('app/team/invite', InviteUserController::class);

    // URL of the form to accept the invitation
    Route::post('app/team/invite/{invitation}', [AcceptInvitationController::class, 'store'])
        ->name('invitation.accept.store');
});

Route::middleware(['auth'])->group(function () {
    Route::redirect('app/settings', '/app/settings/profile');

    Route::get('app/settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('app/settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('app/settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('app/settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('app/settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('app/settings/appearance', 'settings/Appearance')->name('appearance.edit');
});
