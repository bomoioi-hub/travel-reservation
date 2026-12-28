<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\BookingItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssignedBookingController extends Controller
{
    /**
     * Operator melihat bagian booking miliknya setelah customer mengunggah bukti bayar.
     */
    public function __invoke(Request $request): View
    {
        $hidden = [BookingStatus::WaitingForPayment, BookingStatus::Expired];

        return view('bookings.assigned', [
            'items' => BookingItem::where('operator_id', $request->user()->id)
                ->whereHas('booking', fn (Builder $booking) => $booking->whereNotIn('status', $hidden))
                ->with(['booking.customer.customerProfile', 'guests'])
                ->orderByDesc('starts_on')->orderByDesc('id')
                ->paginate(20),
        ]);
    }
}
