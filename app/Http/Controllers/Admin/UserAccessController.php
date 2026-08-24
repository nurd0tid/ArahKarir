<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Rbac\ChangeUserRole;
use App\Enums\RoleName;
use App\Enums\SecurityEventType;
use App\Exceptions\LastSuperadminProtectionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RequestPrivilegedPasswordResetRequest;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use App\Services\Auth\SecurityEventRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

final class UserAccessController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $query = User::query()->with('roles:id,name')->latest('id');
        $search = trim($request->string('search')->toString());

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'ilike', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhere('email', 'ilike', '%'.addcslashes($search, '%_\\').'%');
            });
        }

        return view('admin.access.users.index', [
            'title' => 'Users & Access',
            'users' => $query->paginate(20)->withQueryString(),
            'search' => $search,
            'roles' => RoleName::cases(),
        ]);
    }

    public function updateRole(
        UpdateUserRoleRequest $request,
        User $user,
        ChangeUserRole $roles,
    ): RedirectResponse {
        Gate::authorize('updateRole', $user);
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        try {
            $roles->execute(
                $actor,
                $user,
                $request->role(),
                $request->string('reason')->toString(),
                $request,
            );
        } catch (LastSuperadminProtectionException $exception) {
            throw ValidationException::withMessages(['role' => $exception->getMessage()]);
        }

        return to_route('admin.access.users.index', ['search' => $request->string('search')->toString()])
            ->with('toast_type', 'success')
            ->with('toast_message', 'Role pengguna berhasil diperbarui dan dicatat pada audit keamanan.');
    }

    public function requestPasswordReset(RequestPrivilegedPasswordResetRequest $request, User $user, SecurityEventRecorder $events): RedirectResponse
    {
        Gate::authorize('requestPasswordReset', $user);
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        $events->record(SecurityEventType::PrivilegedPasswordResetRequested, $request, $actor, $user->email, [
            'target_user_public_id' => (string) $user->public_id,
            'reason' => $request->string('reason')->squish()->toString(),
        ]);

        $status = Password::broker()->sendResetLink(['email' => $user->email]);
        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['reset' => 'Permintaan reset sudah dicatat, tetapi email belum dapat dikirim. Coba lagi setelah beberapa saat.']);
        }

        return back()->with('toast_type', 'success')->with('toast_message', 'Tautan reset privileged telah dikirim melalui email dan dicatat pada audit keamanan.');
    }
}
