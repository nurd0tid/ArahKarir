<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Season;
use Illuminate\Contracts\View\View;

final class MemberSeasonPackageController extends Controller
{
    public function __invoke(string $season): View
    {
        $program = Season::query()
            ->where('public_id', $season)
            ->where('is_selectable', true)
            ->firstOrFail();

        return view('member.packages.season', ['title' => 'Paket '.$program->name, 'season' => $program]);
    }
}
