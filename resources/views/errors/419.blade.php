<x-layout title="Sesi halaman sudah berakhir">
    <h1>Sesi halaman sudah berakhir</h1>
    <p class="lead-text mb-4">Formulir terlalu lama terbuka sehingga tidak terkirim. Muat ulang halaman, lalu kirim lagi.</p>
    <a class="btn btn-primary" href="{{ url()->previous() }}">Muat ulang</a>
</x-layout>
