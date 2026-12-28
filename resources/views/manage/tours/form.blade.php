<x-layout :title="$package->exists ? $package->name : 'Tambah paket tur'">
    <h1 class="mb-4">{{ $package->exists ? $package->name : 'Tambah paket tur' }}</h1>
    <div class="row gx-lg-5 gy-5">
        <section class="col-lg-6">
            <form method="POST" action="{{ $package->exists ? route('manage.tours.update', $package) : route('manage.tours.store') }}">
                @csrf
                @if ($package->exists) @method('PUT') @endif
                @include('manage._operator', ['current' => $package->operator_id ? $package->operator : null])
                <x-field name="name" label="Nama paket" :value="$package->name" maxlength="150" required />
                <x-field name="destination" label="Tujuan" :value="$package->destination" maxlength="100" required />
                <x-field name="duration_days" label="Lama perjalanan (hari)" type="number" :value="$package->duration_days" min="1" max="60" required />
                <x-textarea name="description" label="Deskripsi dan rencana perjalanan" :value="$package->description" rows="7" maxlength="5000" required />
                <x-aktif :value="$package->is_active" />
                <button class="btn btn-primary">Simpan paket</button>
                <a class="btn btn-link" href="{{ route('manage.tours.index') }}">Kembali</a>
            </form>
        </section>
        @if ($package->exists)
            <section class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="mb-0">Tanggal keberangkatan</h2>
                    <a class="btn btn-sm btn-primary" href="{{ route('manage.tours.departures.create', $package) }}">Tambah tanggal</a>
                </div>
                @if ($departures->isEmpty())
                    <p class="lead-text">Paket baru tampil di katalog setelah memiliki tanggal keberangkatan.</p>
                @else
                    <div class="table-responsive"><table class="table">
                        <thead><tr><th>Tanggal</th><th>Harga</th><th>Peserta</th><th><span class="visually-hidden">Tindakan</span></th></tr></thead>
                        <tbody>
                            @foreach ($departures as $departure)
                                <tr>
                                    <td><strong><x-tanggal :value="$departure->departs_on" /></strong><br><x-dijual :value="$departure->is_active" /></td>
                                    <td><x-rupiah :value="$departure->price" /></td>
                                    <td>{{ $departure->quota_booked }} dari {{ $departure->quota }}</td>
                                    <td class="text-end"><a class="btn btn-sm btn-outline-ink" href="{{ route('manage.tours.departures.edit', [$package, $departure]) }}" aria-label="Ubah keberangkatan {{ $departure->departs_on->toDateString() }}">Ubah</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @endif
            </section>
        @endif
    </div>
</x-layout>
