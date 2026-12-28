<x-layout title="Keranjang">
    <h1 class="mb-4">Keranjang</h1>
    @if ($lines->isEmpty())
        <p class="lead-text">Keranjang masih kosong. Pilih <a href="{{ route('catalog.flights') }}">penerbangan</a>, <a href="{{ route('catalog.hotels') }}">hotel</a>, atau <a href="{{ route('catalog.tours') }}">tur</a>.</p>
    @else
        @foreach ($lines as $key => $line)
            <article class="offer">
                <div class="offer-main">
                    <h2>{{ $line->product->bookingDescription() }}</h2>
                    <p><x-periode :mulai="$line->startsOn" :selesai="$line->endsOn" /></p>
                    @isset($problems[$key])<p class="state state-off">{{ $problems[$key] }}</p>@endisset
                    @can('book')
                        @for ($index = 0; $index < $line->quantity; $index++)
                            @php($field = "guests.{$key}.{$index}")
                            <div class="mb-2 form-narrow">
                                <label class="form-label" for="{{ $key }}-{{ $index }}">{{ $line->type === 'room_type' ? 'Nama tamu kamar' : ($line->type === 'flight' ? 'Nama penumpang' : 'Nama peserta') }} {{ $index + 1 }}</label>
                                <input form="checkout" id="{{ $key }}-{{ $index }}" name="guests[{{ $key }}][{{ $index }}]" value="{{ old($field) }}" maxlength="150" required @class(['form-control', 'is-invalid' => $errors->has($field)])>
                                @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endfor
                    @endcan
                </div>
                <div class="offer-side">
                    <strong class="price"><x-rupiah :value="$line->subtotal()" /></strong>
                    <span class="text-secondary">{{ $line->quantity }} {{ $line->product->unitLabel() }} x <x-rupiah :value="$line->unitPrice()" /></span>
                    <form method="POST" action="{{ route('cart.destroy', $key) }}" class="mt-2">
                        @csrf @method('DELETE')
                        <button class="btn btn-link p-0" aria-label="Hapus {{ $line->product->bookingDescription() }}">Hapus</button>
                    </form>
                </div>
            </article>
        @endforeach
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mt-4">
            <div>
                <span class="text-secondary">Total</span><br><strong class="fs-2"><x-rupiah :value="$total" /></strong>
                <p class="lead-text mb-0">Setelah memesan, Anda punya waktu {{ $expiryMinutes }} menit untuk mengunggah bukti bayar.</p>
            </div>
            @guest
                <a class="btn btn-primary btn-lg" href="{{ route('bookings.checkout') }}">Masuk untuk memesan</a>
            @endguest
            @can('book')
                <form id="checkout" method="POST" action="{{ route('bookings.store') }}">
                    @csrf
                    <input type="hidden" name="expected_total" value="{{ $total }}">
                    <button class="btn btn-primary btn-lg" @disabled($problems->isNotEmpty())>Buat booking</button>
                </form>
            @endcan
        </div>
    @endif
</x-layout>
