<?php

namespace App\Actions\Admin;

use App\Models\Season;
use Illuminate\Support\Facades\DB;

final class UpsertSeason
{
    /** @param array<string, mixed> $data */
    public function execute(array $data, ?Season $season = null): Season
    {
        return DB::transaction(function () use ($data, $season): Season {
            $season ??= new Season;

            if ((bool) $data['is_default']) {
                $defaults = Season::query()->where('is_default', true);

                if ($season->exists) {
                    $defaults->where($season->getKeyName(), '!=', $season->getKey());
                }

                $defaults->update(['is_default' => false]);
            }

            if (! (bool) $data['requires_entitlement']) {
                $data['required_entitlement_code'] = null;
            }

            $season->fill($data)->save();

            return $season->refresh();
        }, 3);
    }
}
