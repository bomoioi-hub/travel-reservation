<x-layout title="Booking yang ditugaskan">
    <h1 class="mb-4">Booking yang ditugaskan</h1>
    @if ($items->isEmpty())
        <p class="lead-text">Pesanan untuk produk Anda tampil di sini setelah customer mengunggah bukti bayar.</p>
    @else
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Produk</th><th>Tanggal</th><th>Atas nama</th><th>Kontak pemesan</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td><strong>{{ $item->description }}</strong><br><span class="text-secondary">{{ $item->booking->code }}, jumlah {{ $item->quantity }}</span></td>
                        <td><x-tanggal :value="$item->starts_on" /></td>
                        <td>{{ $item->guests->pluck('name')->join(', ') }}</td>
                        <td>{{ $item->booking->customer->name }}<br><span class="text-secondary">{{ $item->booking->customer->customerProfile?->phone ?? '-' }}</span></td>
                        <td><x-status :value="$item->booking->status" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $items->links() }}
    @endif
</x-layout>
