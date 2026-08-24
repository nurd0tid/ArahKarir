<?php

namespace App\Actions\Member;

use App\Models\Season;
use App\Models\User;
use App\Models\UserSeasonPreference;
use Illuminate\Support\Facades\DB;

final class SelectActiveSeason
{
    public function execute(User $user, Season $season): UserSeasonPreference
    {
        return DB::transaction(function () use ($user, $season): UserSeasonPreference {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $preference = UserSeasonPreference::query()->firstOrNew(['user_id' => $lockedUser->getKey()]);
            $preference->user()->associate($lockedUser);
            $preference->season()->associate($season);
            $preference->selected_at = now();
            $preference->save();

            return $preference->refresh();
        }, 3);
    }
}
