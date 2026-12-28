<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentProofController extends Controller
{
    /**
     * Bukti bayar disimpan di luar folder publik; hanya pemilik booking dan pemeriksa yang dapat membukanya.
     */
    public function __invoke(Request $request, Payment $payment): StreamedResponse
    {
        abort_unless($payment->booking->customer_id === $request->user()->id || $request->user()->can('payments.validate'), 404);
        abort_unless(Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
