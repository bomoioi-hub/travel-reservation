<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->roleName() !== RoleName::Owner) {
            return view('dashboard.member', ['user' => $user, 'profile' => $user->profile()]);
        }

        return view('dashboard.owner', [
            'roles' => Role::withCount(['users' => fn ($query) => $query->where('is_active', true)])->orderBy('id')->get(),
            'inactiveCount' => User::where('is_active', false)->count(),
            'recentLogs' => AuditLog::with('user')->latest('id')->limit(8)->get(),
        ]);
    }
}
