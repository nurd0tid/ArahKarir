<?php

namespace App\Http\Controllers\Member;

use App\Actions\Member\UpdateMemberProfile;
use App\Enums\KnowUsFrom;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\UpdateMemberProfileRequest;
use App\Models\City;
use App\Models\Major;
use App\Models\MemberProfile;
use App\Models\Province;
use App\Models\Season;
use App\Models\University;
use App\Models\User;
use App\Services\Media\ProfileAvatarUrlResolver;
use App\Services\Member\ProfileCompletionResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberProfileController extends Controller
{
    public function show(
        Request $request,
        ProfileCompletionResolver $profiles,
        ProfileAvatarUrlResolver $avatars,
    ): View {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $profile = $user->memberProfile ?? new MemberProfile;
        $profile->loadMissing(['province', 'city', 'university', 'major', 'avatarMediaAsset']);
        $seasonPreference = $user->seasonPreference()->with('season')->first();

        return view('member.profile', $this->viewData(
            user: $user,
            profile: $profile,
            completionPercent: $profiles->resolve($user, $profile, $seasonPreference)->percent,
            avatarUrl: $avatars->resolve($profile),
            selectedSeasonPublicId: $seasonPreference?->season?->public_id,
        ));
    }

    public function update(UpdateMemberProfileRequest $request, UpdateMemberProfile $action): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $result = $action->execute($user, $request->validated());

        return to_route('member.profile.show')->with([
            'toast_type' => 'success',
            'toast_message' => $result->completion->complete
                ? 'Profil lengkap dan siap digunakan.'
                : 'Perubahan profil tersimpan.',
        ]);
    }

    /** @return array<string, mixed> */
    private function viewData(
        User $user,
        MemberProfile $profile,
        int $completionPercent,
        string $avatarUrl,
        ?string $selectedSeasonPublicId,
    ): array {
        $provincePublicId = $profile->province?->public_id;

        return [
            'title' => 'Profil Member',
            'user' => $user,
            'profile' => $profile,
            'completionPercent' => $completionPercent,
            'avatarUrl' => $avatarUrl,
            'selectedSeasonPublicId' => $selectedSeasonPublicId,
            'provinces' => Province::query()->where('is_active', true)->orderBy('name')->get(['public_id', 'name']),
            'cities' => $profile->province_id === null
                ? collect()
                : City::query()->where('province_id', $profile->province_id)->where('is_active', true)->orderBy('name')->get(['public_id', 'name']),
            'universities' => University::query()->where('is_active', true)->orderBy('name')->get(['public_id', 'name']),
            'majors' => Major::query()->where('is_active', true)->orderBy('name')->get(['public_id', 'name']),
            'seasons' => Season::query()->where('status', 'active')->where('is_selectable', true)->orderByDesc('year')->get(['public_id', 'name']),
            'knowUsOptions' => array_map(fn (KnowUsFrom $source): array => [
                'value' => $source->value,
                'label' => $source->label(),
            ], KnowUsFrom::cases()),
            'cityEndpointTemplate' => url('/member/profile/reference/provinces/__PROVINCE__/cities'),
        ];
    }
}
