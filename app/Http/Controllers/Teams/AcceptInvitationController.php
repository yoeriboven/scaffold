<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teams;

use App\Domains\Teams\Enum\TeamRole;
use App\Domains\Teams\Models\Invitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

class AcceptInvitationController
{
    public function show(Invitation $invitation)
    {
        Session::remove('invitation');

        return Inertia::render('onboarding/AcceptInvitation', [
            'invitationId' => $invitation->public_id,
            'teamName' => $invitation->team->name,
            'isAlreadyMember' => auth()->user()->belongsToTeam($invitation->team),
        ]);
    }

    public function store(Invitation $invitation)
    {
        abort_if(
            auth()->user()->belongsToTeam($invitation->team),
            409,
            trans('You are already a member of this team.')
        );

        DB::transaction(function () use ($invitation) {
            auth()->user()->joinTeam($invitation->team, TeamRole::MEMBER);

            $invitation->delete();
        });

        return to_route('dashboard');
    }
}
