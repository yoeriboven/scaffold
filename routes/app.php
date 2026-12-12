<?php

declare(strict_types=1);

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Teams\AcceptInvitationController;
use App\Http\Controllers\Teams\InviteUserController;
use App\Http\Controllers\Teams\ShowTeamController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::inertia('dashboard', 'Dashboard')->name('dashboard');

Route::get('team', ShowTeamController::class);
Route::post('team/invite', InviteUserController::class);
Route::get('team/invite/{invitation}', [AcceptInvitationController::class, 'show'])->name('invitation.accept.show')->withoutMiddleware(['auth', 'verified']);
Route::post('team/invite/{invitation}', [AcceptInvitationController::class, 'store'])->name('invitation.accept.store');

Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
Route::get('settings/security', [SecurityController::class, 'edit'])->middleware(RequirePassword::class)->name('security.edit');
Route::put('settings/password', [SecurityController::class, 'update'])->middleware('throttle:6,1')->name('user-password.update');
Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');

Route::redirect('settings', '/app/settings/profile')->withoutMiddleware('verified');
Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit')->withoutMiddleware('verified');
Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update')->withoutMiddleware('verified');
