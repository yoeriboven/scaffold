<?php

declare(strict_types=1);

namespace App\Domains\Teams\Models;

use App\Http\Controllers\Teams\AcceptInvitationController;
use App\Models\Concerns\HasPublicId;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Session;

class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use HasFactory;

    use HasPublicId;

    /**
     * The invitation a guest opened before logging in or registering.
     */
    public static function pending(): ?self
    {
        $publicId = Session::get('invitation');

        if ($publicId === null) {
            return null;
        }

        return static::query()->where('public_id', $publicId)->first();
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function url(): string
    {
        return action([AcceptInvitationController::class, 'show'], $this);
    }
}
