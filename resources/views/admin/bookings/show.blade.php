@php
    use App\Enums\BookingStatus;
    use App\Enums\ReviewStatus;
    $pendingCancellation = $booking->status->isPaidAndOpen() ? $booking->cancellationRequests->firstWhere('status', ReviewStatus::Pending) : null;
@endphp
<x-layout :title="$booking->code">
    <h1>{{ $booking->code }}</h1>
    <p class="fs-5"><x-status :value="$booking->status" /></p>
    <div class="row gx-lg-5 gy-5 mt-0">
        <section class="col-lg-7">
            @include('bookings._items', ['showOperator' => true])
            <h2 class="mt-5 mb-3">Pemesan</h2>
            <dl class="facts">
                <dt>Nama</dt><dd>{{ $booking->customer->name }}</dd>
                <dt>Email</dt><dd>{{ $booking->customer->email }}</dd>
                <dt>Telepon</dt><dd>{{ $booking->customer->customerProfile?->phone ?? '-' }}</dd>
            </dl>
        </section>
        <section class="col-lg-5">
            @if ($pendingCancellation)
                <h2>Putuskan pembatalan</h2>
                <p>Alasan customer: {{ $pendingCancellation->reason }}</p>
                <form method="POST" action="{{ route('admin.cancellations.decide', $pendingCancellation) }}" class="mb-5">
                    @csrf
                    <x-textarea name="decision_note" label="Catatan untuk customer" maxlength="500" required />
                    <button class="btn btn-primary" name="decision" value="approve" onclick="return confirm('Batalkan booking ini dan kembalikan stoknya?')">Setujui pembatalan</button>
                    <button class="btn btn-outline-ink" name="decision" value="reject">Tolak pembatalan</button>
                </form>
            @endif

            <h2>Pembayaran</h2>
            @forelse ($booking->payments as $payment)
                <p><x-status :value="$payment->status" />, <x-rupiah :value="$payment->amount" /><br>Diunggah <x-waktu :value="$payment->created_at" /><br>
                    <a href="{{ route('payments.proof', $payment) }}" target="_blank" rel="noopener">Lihat bukti</a>
                    @if ($payment->review_note)<br>Alasan penolakan: {{ $payment->review_note }}@endif</p>
                @if ($payment->status === ReviewStatus::Pending && $booking->status === BookingStatus::WaitingForValidation)
                    @if ($pendingCancellation)
                        <p class="lead-text">Putuskan pembatalan lebih dahulu sebelum memeriksa bukti ini.</p>
                    @else
                        <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" class="mb-4">
                            @csrf
                            <button class="btn btn-primary">Setujui pembayaran</button>
                        </form>
                        <form method="POST" action="{{ route('admin.payments.reject', $payment) }}">
                            @csrf
                            <x-field name="review_note" label="Alasan penolakan" maxlength="500" required />
                            <button class="btn btn-outline-ink">Tolak bukti</button>
                        </form>
                    @endif
                @endif
            @empty
                <p class="lead-text">Belum ada bukti bayar.</p>
            @endforelse

            @foreach ($booking->cancellationRequests->where('status', '!==', ReviewStatus::Pending) as $cancellation)
                <h2 class="mt-4">Pengajuan pembatalan</h2>
                <p><x-status :value="$cancellation->status" />, <x-waktu :value="$cancellation->decided_at" /><br>Alasan: {{ $cancellation->reason }}<br>Catatan: {{ $cancellation->decision_note }}</p>
            @endforeach
        </section>
    </div>
</x-layout>
