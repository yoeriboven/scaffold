<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teams;

use App\Domains\Teams\Enum\TeamPermission;
use App\Domains\Teams\Mail\InviteUserMail;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class InviteUserController
{
    public function __invoke(Request $request)
    {
        abort_unless(
            auth()->user()->hasTeamPermissionTo(TeamPermission::MANAGE_TEAM),
            403,
        );

        $request->validate([
            'email' => [
                'required',
                'email:strict',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (currentTeam()->users()->where('email', $value)->exists()) {
                        $fail(trans('This person is already a member of your team.'));
                    }
                },
            ],
        ]);

        abort_if(
            RateLimiter::tooManyAttempts($this->rateLimiterKey(currentTeam()->id, $request->email), 1),
            429,
            trans('You can only send an invite to the same team member once per day.')
        );

        $invitation = currentTeam()->invite($request->email);

        Mail::to($request->email)
            ->queue(new InviteUserMail($invitation));

        RateLimiter::increment(
            $this->rateLimiterKey(currentTeam()->id, $request->email),
            strtotime('1 day', 0)
        );

        if ($invitation->wasRecentlyCreated) {
            toast()->success(sprintf('%s %s', trans('Invitation sent to'), $request->email));
        } else {
            toast()->success(sprintf('%s %s', trans('Resent invitation to'), $request->email));
        }

        return to_action(ShowTeamController::class);
    }

    protected function rateLimiterKey(int $teamId, ?string $email): string
    {
        return sprintf('send-invitation.%s.%s', $teamId, $email ?? '');
    }
}
