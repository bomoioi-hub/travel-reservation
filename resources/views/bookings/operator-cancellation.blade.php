<x-layout title="Ajukan pembatalan">
    <h1>Ajukan pembatalan</h1>
    <p class="lead-text">Owner memutuskan pengajuan ini. Selama diperiksa, pesanan tetap berlaku.</p>
    <dl class="facts my-4">
        <dt>Pesanan</dt><dd>{{ $item->description }}</dd>
        <dt>Booking</dt><dd>{{ $item->booking->code }}</dd>
        <dt>Jumlah</dt><dd>{{ $item->quantity }}</dd>
    </dl>
    <form class="form-medium" method="POST" action="{{ route('bookings.assigned.cancel.store', $item) }}">
        @csrf
        <x-textarea name="reason" label="Alasan" rows="4" maxlength="1000" required />
        @if ($openCount > 0)
            @php($onlyWhole = ! $item->canOperatorCancel())
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="whole_product" name="whole_product" value="1" aria-describedby="whole-info" @checked(old('whole_product')) @required($onlyWhole)>
                <label class="form-check-label" for="whole_product">Batalkan seluruh {{ $item->bookable_type === 'flight' ? 'penerbangan' : 'keberangkatan tur' }} ini ({{ $openCount }} pesanan)</label>
                <div class="form-text" id="whole-info">
                    Penjualan langsung dihentikan. Pesanan terkonfirmasi diajukan ke Owner, yang menunggu validasi ditandai, dan yang belum dibayar langsung dibatalkan.
                    @if ($onlyWhole) Pembayaran pesanan ini masih divalidasi, sehingga hanya dapat dibatalkan bersama seluruh produknya. @endif
                </div>
            </div>
        @endif
        <button class="btn btn-primary">Ajukan pembatalan</button>
        <a class="btn btn-link" href="{{ route('bookings.assigned') }}">Kembali</a>
    </form>
</x-layout>
