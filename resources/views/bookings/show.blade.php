@use(App\Services\Settings)
<x-layout :title="$booking->code">
    <h1>{{ $booking->code }}</h1>
    <p class="fs-5"><x-status :value="$booking->status" /></p>
    <div class="row gx-lg-5 gy-5 mt-0">
        <section class="col-lg-7">@include('bookings._items')</section>
        <section class="col-lg-5">
            @if ($booking->isPayable())
                <h2>Bayar sebelum <x-waktu :value="$booking->expires_at" /></h2>
                @if ($booking->payments->isNotEmpty())
                    <div class="alert alert-danger">Bukti sebelumnya ditolak: {{ $booking->payments->first()->review_note }}</div>
                @endif
                <p>Transfer tepat <strong><x-rupiah :value="$booking->total" /></strong> ke rekening ini:</p>
                <dl class="facts mb-4">
                    <dt>Bank</dt><dd>{{ $settings->get(Settings::BANK_NAME) }}</dd>
                    <dt>Nomor</dt><dd>{{ $settings->get(Settings::ACCOUNT_NUMBER) }}</dd>
                    <dt>Atas nama</dt><dd>{{ $settings->get(Settings::ACCOUNT_HOLDER) }}</dd>
                </dl>
                <form method="POST" action="{{ route('bookings.pay', $booking) }}" enctype="multipart/form-data">
                    @csrf
                    <x-field name="proof" label="Bukti bayar" type="file" accept=".jpg,.jpeg,.png,.pdf" hint="JPG, PNG, atau PDF, paling besar 4 MB." required />
                    <button class="btn btn-primary">Unggah bukti bayar</button>
                </form>
                <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="mt-4" onsubmit="return confirm('Batalkan booking ini?')">
                    @csrf
                    <button class="btn btn-link p-0">Batalkan booking</button>
                </form>
            @elseif ($booking->payments->isNotEmpty())
                <h2>Pembayaran</h2>
                @foreach ($booking->payments as $payment)
                    <p><x-status :value="$payment->status" />, diunggah <x-waktu :value="$payment->created_at" /><br><a href="{{ route('payments.proof', $payment) }}" target="_blank" rel="noopener">Lihat bukti</a></p>
                @endforeach
            @endif

            @foreach ($booking->cancellationRequests as $cancellation)
                @if (! $cancellation->isFromOperator())
                    <h2 class="mt-4">Pengajuan pembatalan</h2>
                    <p><x-status :value="$cancellation->status" /><br>Alasan Anda: {{ $cancellation->reason }}
                        @if ($cancellation->decision_note)<br>Catatan: {{ $cancellation->decision_note }}@endif</p>
                @elseif ($cancellation->status === App\Enums\ReviewStatus::Approved)
                    <h2 class="mt-4">Dibatalkan penyedia layanan</h2>
                    <p>{{ $cancellation->item->description }}<br>Catatan: {{ $cancellation->decision_note }}</p>
                @elseif ($cancellation->status === App\Enums\ReviewStatus::Pending)
                    <p class="lead-text mt-4">Ada perubahan dari penyedia layanan yang sedang diperiksa. Kami mengabari Anda lewat email bila booking ini terpengaruh.</p>
                @endif
            @endforeach

            @if ($booking->canRequestCancellation())
                <h2 class="mt-5">Ajukan pembatalan</h2>
                <p class="lead-text">Booking yang sudah dibayar hanya dapat dibatalkan setelah disetujui. Pengembalian dana dibicarakan di luar aplikasi ini.</p>
                <form method="POST" action="{{ route('bookings.request-cancellation', $booking) }}">
                    @csrf
                    <x-textarea name="reason" label="Alasan" maxlength="1000" required />
                    <button class="btn btn-outline-ink">Ajukan pembatalan</button>
                </form>
            @endif
        </section>
    </div>
</x-layout>
