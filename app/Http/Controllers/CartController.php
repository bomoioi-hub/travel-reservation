<?php

namespace App\Http\Controllers;

use App\Services\BookingLine;
use App\Services\Cart;
use App\Services\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Cart $cart, Settings $settings): View
    {
        $lines = $cart->lines();

        return view('cart.index', [
            'lines' => $lines,
            'problems' => $lines->map(fn (BookingLine $line) => $line->problem())->filter(),
            'total' => $lines->sum(fn (BookingLine $line) => $line->subtotal()),
            'expiryMinutes' => $settings->bookingExpiryMinutes(),
        ]);
    }

    public function store(Request $request, Cart $cart, Settings $settings): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(BookingLine::TYPES))],
            'id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'between:1,'.Cart::MAX_QUANTITY],
            'starts_on' => ['required_if:type,room_type', 'nullable', 'date_format:Y-m-d', 'after_or_equal:'.$settings->today()],
            'ends_on' => ['required_if:type,room_type', 'nullable', 'date_format:Y-m-d', 'after:starts_on'],
        ]);
        $isRoom = $data['type'] === 'room_type';

        if ($isRoom && CarbonImmutable::parse($data['starts_on'])->diffInDays($data['ends_on']) > CatalogController::MAX_NIGHTS) {
            throw ValidationException::withMessages(['ends_on' => 'Masa inap paling lama '.CatalogController::MAX_NIGHTS.' malam.']);
        }

        $cart->put([
            'type' => $data['type'],
            'id' => (int) $data['id'],
            'quantity' => (int) $data['quantity'],
            'starts_on' => $isRoom ? $data['starts_on'] : null,
            'ends_on' => $isRoom ? $data['ends_on'] : null,
        ]);

        return redirect()->route('cart.index')->with('status', 'Produk masuk ke keranjang. Stok baru ditahan setelah Anda memesan.');
    }

    public function destroy(Cart $cart, string $key): RedirectResponse
    {
        $cart->remove($key);

        return redirect()->route('cart.index')->with('status', 'Produk dihapus dari keranjang.');
    }
}
