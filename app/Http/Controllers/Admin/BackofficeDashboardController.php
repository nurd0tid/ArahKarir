<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Rbac\RoleDashboardResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class BackofficeDashboardController extends Controller
{
    public function __invoke(Request $request, RoleDashboardResolver $dashboards): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $dashboard = $dashboards->resolve($user);

        return view('admin.dashboard', [
            'title' => $dashboard->title,
            'dashboard' => $dashboard,
        ]);
    }
}
