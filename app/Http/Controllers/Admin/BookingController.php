<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Payment;
use App\Services\BookingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): View
    {
        $status = BookingStatus::tryFrom((string) $request->string('status'));
        $onlyCancellations = $request->boolean('pembatalan');
        $search = trim((string) $request->string('cari'));
        $term = '%'.addcslashes($search, '%_\\').'%';

        $bookings = Booking::with(['customer', 'items'])
            ->withExists(['cancellationRequests as has_pending_cancellation' => fn (Builder $query) => $query->where('status', ReviewStatus::Pending)])
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($onlyCancellations, fn (Builder $query) => $query->whereRelation('cancellationRequests', 'status', '=', ReviewStatus::Pending->value))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('code', 'like', $term)
                ->orWhereHas('customer', fn (Builder $customer) => $customer->whereAny(['name', 'email'], 'like', $term))))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.bookings.index', compact('bookings', 'status', 'onlyCancellations', 'search'));
    }

    public function show(Booking $booking): View
    {
        return view('admin.bookings.show', [
            'booking' => $booking->load(['customer.customerProfile', 'items.guests', 'items.operator', 'payments', 'cancellationRequests.item.operator']),
        ]);
    }

    public function approvePayment(Request $request, Payment $payment): RedirectResponse
    {
        $this->bookings->approvePayment($payment, $request->user());

        return back()->with('status', 'Pembayaran disetujui. Booking terkonfirmasi.'.($payment->booking->hasPendingCancellation() ? ' Putuskan juga pembatalan dari operator.' : ''));
    }

    public function rejectPayment(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['required', 'string', 'max:500']]);
        $this->bookings->rejectPayment($payment, $request->user(), $data['review_note']);

        return back()->with('status', $payment->booking()->firstOrFail()->status === BookingStatus::Cancelled
            ? 'Bukti ditolak dan booking dibatalkan karena produknya sudah dibatalkan operator.'
            : 'Bukti ditolak. Customer mendapat batas waktu baru untuk mengunggah ulang.');
    }

    public function decideCancellation(Request $request, CancellationRequest $cancellation): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'decision_note' => ['required', 'string', 'max:500'],
        ]);
        $decide = $request->boolean('whole_product') ? 'decideForWholeProduct' : 'decideCancellation';
        $isApproved = $data['decision'] === 'approve';
        $count = (int) $this->bookings->{$decide}($cancellation, $request->user(), $isApproved, $data['decision_note']);

        return back()->with('status', $isApproved ? 'Pembatalan disetujui dan stok dikembalikan.'.($count > 1 ? " {$count} pengajuan diputuskan." : '') : 'Pembatalan ditolak. Pesanan tetap berlaku.');
    }
}
