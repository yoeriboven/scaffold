<?php

declare(strict_types=1);

namespace App\Domains\Teams\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\User;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    use HasPublicId;

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function users(): BelongsToMany
    {
        return $this
            ->belongsToMany(User::class)
            ->as('membership')
            ->withPivot(['role', 'permissions'])
            ->withTimestamps()
            ->using(TeamMembership::class);
    }

    public function invite(string $email): Invitation
    {
        return $this->invitations()->firstOrCreate([
            'email' => $email,
        ]);
    }
}
