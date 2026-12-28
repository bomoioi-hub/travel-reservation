<x-layout :bleed="true">
    @inject('settings', App\Services\Settings::class)
    <section class="hero">
        <div class="container hero-grid">
            <div class="hero-text">
                <h1>Pesawat, hotel, dan tur dalam satu booking</h1>
                <p>Transfer sekali untuk seluruh perjalanan, lalu pantau sampai terkonfirmasi</p>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-dark btn-lg" href="{{ route('catalog.flights') }}">Cari penerbangan</a>
                    @guest
                        <a class="btn btn-outline-ink btn-lg" href="{{ route('register') }}">Buat akun</a>
                    @else
                        <a class="btn btn-outline-ink btn-lg" href="{{ route('dashboard') }}">Buka dasbor</a>
                    @endguest
                </div>
            </div>
            <figure class="m-0">
                <div class="pass">
                    <div class="pass-head"><span>TR-7K2M9QXA</span><span>Terkonfirmasi</span></div>
                    <div class="pass-body">
                        <div class="route">
                            <span class="route-time">08.30</span><div class="route-line" aria-hidden="true"></div><span class="route-time route-end">11.00</span>
                            <span class="route-city">Medan</span><span class="route-duration">2 jam 30 menit</span><span class="route-city route-end">Jakarta</span>
                        </div>
                    </div>
                    <div class="pass-tear pass-body">
                        <div class="pass-row"><span>Penerbangan, 2 kursi</span><span>Rp2.700.000</span></div>
                        <div class="pass-row"><span>Hotel, 1 kamar 2 malam</span><span>Rp900.000</span></div>
                        <div class="pass-row"><span>Tur 3 hari, 2 peserta</span><span>Rp3.500.000</span></div>
                        <div class="pass-row pass-total"><span>Total</span><span>Rp7.100.000</span></div>
                    </div>
                </div>
                <figcaption class="small mt-3">Contoh booking</figcaption>
            </figure>
        </div>
    </section>
    <section class="container py-5">
        <h2 class="mb-4">Cara memesan</h2>
        <ol class="steps">
            <li>Pilih tiket pesawat, kamar hotel, atau paket tur</li>
            <li>Transfer dan unggah bukti bayar dalam {{ $settings->bookingExpiryMinutes() }} menit, sebelum booking dibatalkan otomatis</li>
            <li>Tunggu pembayaran diperiksa sampai booking terkonfirmasi</li>
        </ol>
    </section>
</x-layout>
