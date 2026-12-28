<x-layout :title="$hotel->exists ? $hotel->name : 'Tambah hotel'">
    <h1 class="mb-4">{{ $hotel->exists ? $hotel->name : 'Tambah hotel' }}</h1>
    <div class="row gx-lg-5 gy-5">
        <section class="col-lg-6">
            <form method="POST" action="{{ $hotel->exists ? route('manage.hotels.update', $hotel) : route('manage.hotels.store') }}">
                @csrf
                @if ($hotel->exists) @method('PUT') @endif
                @include('manage._operator', ['current' => $hotel->operator_id ? $hotel->operator : null])
                <x-field name="name" label="Nama hotel" :value="$hotel->name" maxlength="150" required />
                <x-field name="city" label="Kota" :value="$hotel->city" maxlength="100" required />
                <x-textarea name="address" label="Alamat" :value="$hotel->address" rows="2" maxlength="500" required />
                <x-textarea name="description" label="Deskripsi" :value="$hotel->description" rows="4" maxlength="3000" />
                <x-aktif :value="$hotel->is_active" />
                <button class="btn btn-primary">Simpan hotel</button>
                <a class="btn btn-link" href="{{ route('manage.hotels.index') }}">Kembali</a>
            </form>
        </section>
        @if ($hotel->exists)
            <section class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="mb-0">Jenis kamar</h2>
                    <a class="btn btn-sm btn-primary" href="{{ route('manage.hotels.rooms.create', $hotel) }}">Tambah kamar</a>
                </div>
                @if ($rooms->isEmpty())
                    <p class="lead-text">Hotel baru tampil di katalog setelah memiliki satu jenis kamar.</p>
                @else
                    <div class="table-responsive"><table class="table">
                        <thead><tr><th>Kamar</th><th>Per malam</th><th>Jumlah</th><th><span class="visually-hidden">Tindakan</span></th></tr></thead>
                        <tbody>
                            @foreach ($rooms as $room)
                                <tr>
                                    <td><strong>{{ $room->name }}</strong><br><x-dijual :value="$room->is_active" /></td>
                                    <td><x-rupiah :value="$room->price_per_night" /></td>
                                    <td>{{ $room->rooms_total }}</td>
                                    <td class="text-end"><a class="btn btn-sm btn-outline-ink" href="{{ route('manage.hotels.rooms.edit', [$hotel, $room]) }}" aria-label="Ubah kamar {{ $room->name }}">Ubah</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @endif
            </section>
        @endif
    </div>
</x-layout>
