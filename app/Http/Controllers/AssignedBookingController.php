<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\BookingItem;
use App\Services\BookingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssignedBookingController extends Controller
{
    /**
     * Operator melihat bagian booking miliknya setelah customer mengunggah bukti bayar.
     */
    public function index(Request $request): View
    {
        $hidden = [BookingStatus::WaitingForPayment, BookingStatus::Expired];

        return view('bookings.assigned', [
            'items' => BookingItem::where('operator_id', $request->user()->id)
                ->whereHas('booking', fn (Builder $booking) => $booking->whereNotIn('status', $hidden))
                ->with(['booking.customer.customerProfile', 'guests', 'cancellationRequests'])
                ->orderByDesc('starts_on')->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    public function createCancellation(Request $request, BookingService $bookings, int $item): View|RedirectResponse
    {
        $item = $this->own($request, $item);

        if (! $item->canOperatorCancel()) {
            return redirect()->route('bookings.assigned')->withErrors(['booking' => 'Pesanan ini tidak dapat diajukan untuk dibatalkan, atau pengajuannya sedang diperiksa.']);
        }

        return view('bookings.operator-cancellation', [
            'item' => $item,
            'sameProductCount' => $item->bookable_type === 'room_type' ? 0 : $bookings->confirmedItemsLike($item)->count(),
        ]);
    }

    public function storeCancellation(Request $request, BookingService $bookings, int $item): RedirectResponse
    {
        $item = $this->own($request, $item);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $count = $bookings->requestItemCancellation($item, $request->user(), $data['reason'], $request->boolean('whole_product'));

        return redirect()->route('bookings.assigned')->with('status', "Pembatalan {$count} pesanan diajukan. Pesanan tetap berlaku sampai Owner memutuskan.");
    }

    private function own(Request $request, int $item): BookingItem
    {
        return BookingItem::with('booking')->where('operator_id', $request->user()->id)->findOrFail($item);
    }
}
