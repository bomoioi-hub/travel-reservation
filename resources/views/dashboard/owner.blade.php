<x-layout title="Dasbor">
    <h1 class="mb-4">Dasbor</h1>
    @unless ($canSell)
        <div class="alert alert-warning">Pemesanan masih ditutup karena rekening pembayaran belum diisi. <a class="alert-link" href="{{ route('admin.settings.edit') }}">Isi rekening</a></div>
    @endunless
    @if ($paymentCount || $cancellationCount)
        <section class="mb-5">
            <h2 class="mb-3">Perlu diputuskan</h2>
            <div class="d-flex flex-wrap gap-3">
                @if ($paymentCount)<a class="btn btn-dark" href="{{ route('admin.bookings.index', ['status' => 'WAITING_FOR_VALIDATION']) }}">{{ $paymentCount }} bukti bayar</a>@endif
                @if ($cancellationCount)<a class="btn btn-dark" href="{{ route('admin.bookings.index', ['pembatalan' => 1]) }}">{{ $cancellationCount }} pengajuan pembatalan</a>@endif
            </div>
        </section>
    @endif
    <div class="row gx-lg-5 gy-5">
        <section class="col-lg-4">
            <h2 class="mb-3">Akun aktif</h2>
            <dl class="facts">
                @foreach ($roles as $role)
                    <dt><a href="{{ route('admin.users.index', ['peran' => $role->name, 'status' => 'aktif']) }}">{{ $role->label }}</a></dt>
                    <dd>{{ $role->users_count }}</dd>
                @endforeach
            </dl>
            @if ($inactiveCount > 0)
                <p class="mt-3"><a href="{{ route('admin.users.index', ['status' => 'nonaktif']) }}">{{ $inactiveCount }} akun dinonaktifkan</a></p>
            @endif
            <a class="btn btn-primary mt-3" href="{{ route('admin.users.create') }}">Tambah pengguna</a>
        </section>
        <section class="col-lg-8">
            <h2 class="mb-3">Aktivitas terbaru</h2>
            @include('admin._audit-table', ['logs' => $recentLogs])
            <a href="{{ route('admin.audit.index') }}">Lihat seluruh jejak audit</a>
        </section>
    </div>
</x-layout>
