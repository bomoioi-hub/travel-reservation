<x-layout :bleed="true">
    <section class="hero">
        <div class="container">
            <h1>Pesawat, hotel, dan tur lokal</h1>
            <p class="mt-3 mb-4">Pesan seluruh perjalanan dari satu akun, lalu pantau pembayarannya sampai dikonfirmasi.</p>
            @guest
                <a class="btn btn-dark btn-lg" href="{{ route('register') }}">Buat akun</a>
            @else
                <a class="btn btn-dark btn-lg" href="{{ route('dashboard') }}">Buka dasbor</a>
            @endguest
        </div>
    </section>
    <section class="container py-5">
        <h2 class="mb-4">Cara memesan</h2>
        @inject('settings', App\Services\Settings::class)
        <ol class="steps">
            <li>Pilih tiket pesawat, kamar hotel, atau paket tur.</li>
            <li>Transfer dan unggah bukti bayar dalam {{ $settings->bookingExpiryMinutes() }} menit. Lewat dari itu, booking dibatalkan otomatis.</li>
            <li>Pembayaran diperiksa. Setelah disetujui, booking Anda dikonfirmasi.</li>
        </ol>
    </section>
</x-layout>
