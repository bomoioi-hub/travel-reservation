<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingService;
use App\Services\Cart;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

/**
 * Booking dari sisi customer. Setiap pencarian dibatasi pada booking miliknya sendiri.
 */
class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): View
    {
        return view('bookings.index', [
            'bookings' => Booking::where('customer_id', $request->user()->id)->with('items')->latest('id')->paginate(15),
        ]);
    }

    public function show(Request $request, Settings $settings, string $code): View
    {
        $booking = $this->own($request, $code)->load(['items.guests', 'payments', 'cancellationRequests.item']);

        return view('bookings.show', compact('booking', 'settings'));
    }

    public function store(Request $request, Cart $cart): RedirectResponse
    {
        $rules = ['expected_total' => ['required', 'integer']];

        foreach ($cart->lines() as $key => $line) {
            $rules["guests.{$key}"] = ['required', 'array', 'size:'.$line->quantity];
            $rules["guests.{$key}.*"] = ['required', 'string', 'max:150'];
        }

        $data = $request->validate($rules, [], ['guests.*.*' => 'nama']);
        $lines = $cart->data();
        $guests = [];

        foreach (array_keys($lines) as $key) {
            $guests[$key] = array_values($data['guests'][$key] ?? []);
        }

        $booking = $this->bookings->create($request->user(), $lines, $guests, (int) $data['expected_total']);
        $cart->clear();

        return redirect()->route('bookings.show', $booking)->with('status', 'Booking dibuat. Selesaikan pembayaran sebelum batas waktunya.');
    }

    public function cancel(Request $request, string $code): RedirectResponse
    {
        $this->bookings->cancelUnpaid($this->own($request, $code));

        return back()->with('status', 'Booking dibatalkan.');
    }

    public function pay(Request $request, string $code): RedirectResponse
    {
        $booking = $this->own($request, $code);
        $request->validate(['proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096']]);
        $path = $request->file('proof')->store('payment-proofs', 'local');

        try {
            $this->bookings->submitPayment($booking, $path);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        return back()->with('status', 'Bukti bayar diunggah dan menunggu diperiksa.');
    }

    public function requestCancellation(Request $request, string $code): RedirectResponse
    {
        $booking = $this->own($request, $code);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->bookings->requestCancellation($booking, $data['reason']);

        return back()->with('status', 'Pengajuan pembatalan dikirim. Booking tetap berlaku sampai diputuskan.');
    }

    private function own(Request $request, string $code): Booking
    {
        return Booking::where('customer_id', $request->user()->id)->where('code', $code)->firstOrFail();
    }
}
