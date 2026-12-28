<x-layout title="Kelola penerbangan">
    @include('manage._tabs')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="mb-0">Penerbangan</h1>
        <a class="btn btn-primary" href="{{ route('manage.flights.create') }}">Tambah penerbangan</a>
    </div>
    @if ($flights->isEmpty())
        <p class="lead-text">Belum ada penerbangan. Tambahkan yang pertama agar dapat dipesan customer.</p>
    @else
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Penerbangan</th><th>Berangkat</th><th>Harga</th><th>Kursi terpesan</th><th>Status</th><th><span class="visually-hidden">Tindakan</span></th></tr></thead>
            <tbody>
                @foreach ($flights as $flight)
                    <tr>
                        <td><strong>{{ $flight->origin }} ke {{ $flight->destination }}</strong><br><span class="text-secondary">{{ $flight->airline }} {{ $flight->flight_number }}, {{ $flight->operator->name }}</span></td>
                        <td><x-waktu :value="$flight->departs_at" /></td>
                        <td><x-rupiah :value="$flight->price" /></td>
                        <td>{{ $flight->seats_booked }} dari {{ $flight->seats_total }}</td>
                        <td><x-dijual :value="$flight->is_active" /></td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-ink" href="{{ route('manage.flights.edit', $flight) }}" aria-label="Ubah {{ $flight->flight_number }}">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $flights->links() }}
    @endif
</x-layout>
