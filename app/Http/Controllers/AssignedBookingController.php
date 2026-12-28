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

        if (! $item->canOperatorCancel() && ! $item->canWithdrawProduct()) {
            return redirect()->route('bookings.assigned')->withErrors(['booking' => 'Pesanan ini tidak dapat diajukan untuk dibatalkan, atau pengajuannya sedang diperiksa.']);
        }

        return view('bookings.operator-cancellation', [
            'item' => $item,
            'openCount' => $item->canWithdrawProduct() ? $bookings->openItemsLike($item)->count() : 0,
        ]);
    }

    public function storeCancellation(Request $request, BookingService $bookings, int $item): RedirectResponse
    {
        $item = $this->own($request, $item);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        if (! $request->boolean('whole_product')) {
            $bookings->requestItemCancellation($item, $request->user(), $data['reason']);

            return redirect()->route('bookings.assigned')->with('status', 'Pembatalan diajukan. Pesanan tetap berlaku sampai Owner memutuskan.');
        }

        $counts = $bookings->withdrawProduct($item, $request->user(), $data['reason']);

        return redirect()->route('bookings.assigned')->with('status', "Penjualan dihentikan. {$counts['requested']} pesanan diajukan ke Owner, {$counts['flagged']} yang menunggu validasi ditandai, dan {$counts['closed']} yang belum dibayar dibatalkan.");
    }

    private function own(Request $request, int $item): BookingItem
    {
        return BookingItem::with('booking')->where('operator_id', $request->user()->id)->findOrFail($item);
    }
}
