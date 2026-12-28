@php
    use App\Enums\BookingStatus;
    use App\Enums\ReviewStatus;
    $pendingCancellations = $booking->status->isPaidAndOpen() ? $booking->cancellationRequests->where('status', ReviewStatus::Pending) : collect();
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
            @foreach ($pendingCancellations as $cancellation)
                @php($sameProduct = $cancellation->isFromOperator() ? App\Models\CancellationRequest::pendingForSameProduct($cancellation)->count() : 0)
                <h2>{{ $cancellation->isFromOperator() ? 'Pembatalan dari operator' : 'Pembatalan dari customer' }}</h2>
                @if ($cancellation->isFromOperator())
                    <p><strong>{{ $cancellation->item->description }}</strong><br>Diajukan {{ $cancellation->item->operator->name }}. Hanya bagian ini yang dibatalkan.</p>
                @endif
                <p>Alasan: {{ $cancellation->reason }}</p>
                <form method="POST" action="{{ route('admin.cancellations.decide', $cancellation) }}" class="mb-5">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="note-{{ $cancellation->id }}">{{ $cancellation->isFromOperator() ? 'Catatan untuk customer dan operator' : 'Catatan untuk customer' }}</label>
                        <textarea class="form-control" id="note-{{ $cancellation->id }}" name="decision_note" rows="3" maxlength="500" required></textarea>
                    </div>
                    @if ($sameProduct > 0)
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="whole-{{ $cancellation->id }}" name="whole_product" value="1">
                            <label class="form-check-label" for="whole-{{ $cancellation->id }}">Terapkan juga pada {{ $sameProduct }} pengajuan lain untuk produk yang sama</label>
                        </div>
                    @endif
                    <button class="btn btn-primary" name="decision" value="approve" onclick="return confirm('Setujui pembatalan ini dan kembalikan stoknya?')">Setujui pembatalan</button>
                    <button class="btn btn-outline-ink" name="decision" value="reject">Tolak pembatalan</button>
                </form>
            @endforeach

            <h2>Pembayaran</h2>
            @forelse ($booking->payments as $payment)
                <p><x-status :value="$payment->status" />, <x-rupiah :value="$payment->amount" /><br>Diunggah <x-waktu :value="$payment->created_at" /><br>
                    <a href="{{ route('payments.proof', $payment) }}" target="_blank" rel="noopener">Lihat bukti</a>
                    @if ($payment->review_note)<br>Alasan penolakan: {{ $payment->review_note }}@endif</p>
                @if ($payment->status === ReviewStatus::Pending && $booking->status === BookingStatus::WaitingForValidation)
                    @if ($pendingCancellations->isNotEmpty())
                        <p class="lead-text">Putuskan pembatalan lebih dahulu sebelum memeriksa bukti ini.</p>
                    @else
                        @php($withdrawn = $booking->items->filter(fn ($item) => $item->isWithdrawn()))
                        @if ($withdrawn->isNotEmpty())
                            <div class="alert alert-danger">
                                <strong>Operator sudah membatalkan produk ini:</strong>
                                @foreach ($withdrawn as $item)<br>{{ $item->description }}. Alasan: {{ $item->withdrawal_reason }}@endforeach
                                <hr>
                                Setujui bila dananya sudah masuk; pengajuan pembatalannya langsung dibuat untuk Anda putuskan. Bila bukti ditolak, seluruh booking dibatalkan.
                            </div>
                        @endif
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
                <h2 class="mt-4">{{ $cancellation->isFromOperator() ? 'Pembatalan dari operator' : 'Pembatalan dari customer' }}</h2>
                <p><x-status :value="$cancellation->status" />, <x-waktu :value="$cancellation->decided_at" /><br>Alasan: {{ $cancellation->reason }}<br>Catatan: {{ $cancellation->decision_note }}</p>
            @endforeach
        </section>
    </div>
</x-layout>
