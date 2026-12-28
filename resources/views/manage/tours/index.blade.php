<x-layout title="Kelola tur">
    @include('manage._tabs')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="mb-0">Paket tur</h1>
        <a class="btn btn-primary" href="{{ route('manage.tours.create') }}">Tambah paket</a>
    </div>
    @if ($packages->isEmpty())
        <p class="lead-text">Belum ada paket tur. Tambahkan paket, lalu isi tanggal keberangkatannya.</p>
    @else
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Paket</th><th>Lama</th><th>Keberangkatan mendatang</th><th>Status</th><th><span class="visually-hidden">Tindakan</span></th></tr></thead>
            <tbody>
                @foreach ($packages as $package)
                    <tr>
                        <td><strong>{{ $package->name }}</strong><br><span class="text-secondary">{{ $package->destination }}, {{ $package->operator->name }}</span></td>
                        <td>{{ $package->duration_days }} hari</td>
                        <td>{{ $package->departures_count }}</td>
                        <td><x-dijual :value="$package->is_active" /></td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-ink" href="{{ route('manage.tours.edit', $package) }}" aria-label="Ubah {{ $package->name }}">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $packages->links() }}
    @endif
</x-layout>
