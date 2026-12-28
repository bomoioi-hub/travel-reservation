<x-layout title="Kelola hotel">
    @include('manage._tabs')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="mb-0">Hotel</h1>
        <a class="btn btn-primary" href="{{ route('manage.hotels.create') }}">Tambah hotel</a>
    </div>
    @if ($hotels->isEmpty())
        <p class="lead-text">Belum ada hotel. Tambahkan hotel, lalu isi jenis kamarnya.</p>
    @else
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Hotel</th><th>Jenis kamar</th><th>Status</th><th><span class="visually-hidden">Tindakan</span></th></tr></thead>
            <tbody>
                @foreach ($hotels as $hotel)
                    <tr>
                        <td><strong>{{ $hotel->name }}</strong><br><span class="text-secondary">{{ $hotel->city }}, {{ $hotel->operator->name }}</span></td>
                        <td>{{ $hotel->room_types_count }}</td>
                        <td><x-dijual :value="$hotel->is_active" /></td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-ink" href="{{ route('manage.hotels.edit', $hotel) }}" aria-label="Ubah {{ $hotel->name }}">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $hotels->links() }}
    @endif
</x-layout>
