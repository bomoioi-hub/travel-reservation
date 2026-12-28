<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\CancellationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Settings $settings): View
    {
        $user = $request->user();

        if ($user->roleName() !== RoleName::Owner) {
            return view('dashboard.member', [
                'user' => $user,
                'profile' => $user->profile(),
                'bookings' => Booking::where('customer_id', $user->id)->with('items')->latest('id')->limit(5)->get(),
                'assignedCount' => BookingItem::active()->where('operator_id', $user->id)->whereRelation('booking', 'status', '=', BookingStatus::Confirmed->value)->count(),
            ]);
        }

        return view('dashboard.owner', [
            'roles' => Role::withCount(['users' => fn ($query) => $query->where('is_active', true)])->orderBy('id')->get(),
            'inactiveCount' => User::where('is_active', false)->count(),
            'paymentCount' => Booking::where('status', BookingStatus::WaitingForValidation)->count(),
            'cancellationCount' => CancellationRequest::where('status', ReviewStatus::Pending)->count(),
            'canSell' => $settings->hasBankAccount(),
            'recentLogs' => AuditLog::with('user')->latest('id')->limit(8)->get(),
        ]);
    }
}
