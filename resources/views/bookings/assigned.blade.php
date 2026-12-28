<x-layout title="Booking yang ditugaskan">
    <h1 class="mb-4">Booking yang ditugaskan</h1>
    @if ($items->isEmpty())
        <p class="lead-text">Pesanan untuk produk Anda tampil di sini setelah customer mengunggah bukti bayar.</p>
    @else
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Produk</th><th>Tanggal</th><th>Atas nama</th><th>Kontak pemesan</th><th>Status</th><th><span class="visually-hidden">Tindakan</span></th></tr></thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td><strong>{{ $item->description }}</strong><br><span class="text-secondary">{{ $item->booking->code }}, jumlah {{ $item->quantity }}</span></td>
                        <td><x-tanggal :value="$item->starts_on" /></td>
                        <td>{{ $item->guests->pluck('name')->join(', ') }}</td>
                        <td>{{ $item->booking->customer->name }}<br><span class="text-secondary">{{ $item->booking->customer->customerProfile?->phone ?? '-' }}</span></td>
                        <td>
                            <x-status :value="$item->isCancelled() ? App\Enums\BookingStatus::Cancelled : $item->booking->status" />
                            @if ($item->isWithdrawn() && $item->booking->status === App\Enums\BookingStatus::WaitingForValidation)<br><span class="text-secondary">Diajukan batal setelah pembayaran divalidasi</span>@endif
                            @if ($request = $item->cancellationRequests->first())
                                @if ($request->status === App\Enums\ReviewStatus::Pending)<br><span class="text-secondary">Pembatalan diperiksa Owner</span>
                                @elseif ($request->status === App\Enums\ReviewStatus::Rejected)<br><span class="text-secondary">Pembatalan ditolak: {{ $request->decision_note }}</span>@endif
                            @endif
                        </td>
                        <td class="text-end">@if ($item->canOperatorCancel() || $item->canWithdrawProduct())<a class="btn btn-sm btn-outline-ink" href="{{ route('bookings.assigned.cancel', $item) }}" aria-label="Ajukan pembatalan {{ $item->booking->code }}">Ajukan batal</a>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $items->links() }}
    @endif
</x-layout>
