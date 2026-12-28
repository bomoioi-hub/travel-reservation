@php($isOperator = $user->roleName()->isOperator())
<x-layout title="Dasbor">
    <h1 class="mb-4">Halo, {{ $user->name }}</h1>
    @if (blank($profile?->phone))
        <div class="alert alert-warning">
            Nomor telepon Anda belum diisi. <a class="alert-link" href="{{ route('profile.edit') }}">Lengkapi profil</a>
        </div>
    @endif
    <div class="row gx-lg-5 gy-5">
        <section class="col-lg-7">
            @if ($isOperator)
                <h2>Booking yang ditugaskan</h2>
                <p class="lead-text">{{ $assignedCount ? $assignedCount.' pesanan terkonfirmasi untuk produk Anda.' : 'Belum ada pesanan terkonfirmasi untuk produk Anda.' }}</p>
                <a class="btn btn-primary" href="{{ route('bookings.assigned') }}">Lihat booking</a>
                <a class="btn btn-link" href="{{ route('manage.index') }}">Kelola produk</a>
            @else
                <h2 class="mb-3">Booking terbaru</h2>
                @include('bookings._table')
            @endif
        </section>
        <section class="col-lg-5">
            <h2 class="mb-3">Profil</h2>
            <dl class="facts">
                <dt>Peran</dt><dd>{{ $user->role->label }}</dd>
                @if ($isOperator)
                    <dt>Perusahaan</dt><dd>{{ $profile?->company_name ?? '-' }}</dd>
                @endif
                <dt>Email</dt><dd>{{ $user->email }}</dd>
                <dt>Telepon</dt><dd>{{ $profile?->phone ?? '-' }}</dd>
            </dl>
            <a class="btn btn-outline-ink btn-sm mt-3" href="{{ route('profile.edit') }}">Ubah profil</a>
        </section>
    </div>
</x-layout>
