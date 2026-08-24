<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\UpsertSeason;
use App\Enums\SeasonStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertSeasonRequest;
use App\Models\Season;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

final class SeasonController extends Controller
{
    public function index(): View
    {
        return view('admin.seasons.index', [
            'title' => 'Season',
            'seasons' => Season::query()->orderBy('display_order')->orderByDesc('year')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.seasons.form', [
            'title' => 'Buat Season',
            'season' => new Season(['status' => SeasonStatus::Draft, 'is_selectable' => true]),
        ]);
    }

    public function store(UpsertSeasonRequest $request, UpsertSeason $action): RedirectResponse
    {
        $season = $action->execute($request->validated());

        return to_route('admin.seasons.edit', $season)->with('toast_message', 'Season berhasil dibuat.');
    }

    public function edit(Season $season): View
    {
        return view('admin.seasons.form', ['title' => 'Edit Season', 'season' => $season]);
    }

    public function update(UpsertSeasonRequest $request, Season $season, UpsertSeason $action): RedirectResponse
    {
        $action->execute($request->validated(), $season);

        return to_route('admin.seasons.edit', $season)->with('toast_message', 'Season berhasil diperbarui.');
    }

    public function destroy(Season $season): RedirectResponse
    {
        if ($season->is_default) {
            throw ValidationException::withMessages(['season' => 'Pilih season default lain sebelum mengarsipkan season ini.']);
        }

        $season->forceFill(['status' => SeasonStatus::Archived, 'is_selectable' => false])->save();

        return to_route('admin.seasons.index')->with('toast_message', 'Season diarsipkan.');
    }
}
