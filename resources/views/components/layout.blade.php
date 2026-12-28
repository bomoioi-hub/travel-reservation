@props(['title' => null, 'bleed' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | ' : '' }}{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
    <a href="#konten" class="visually-hidden-focusable p-2">Langsung ke isi</a>
    <header class="signboard">
        <nav class="navbar navbar-expand-lg container" aria-label="Navigasi utama">
            <a class="navbar-brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav me-auto">
                    @if (auth()->guest() || auth()->user()->roleName() === App\Enums\RoleName::Customer)
                        <x-nav-item route="catalog.flights" active="catalog.flights">Penerbangan</x-nav-item>
                        <x-nav-item route="catalog.hotels" active="catalog.hotel*">Hotel</x-nav-item>
                        <x-nav-item route="catalog.tours" active="catalog.tour*">Tur</x-nav-item>
                        <x-nav-item route="cart.index" active="cart.*">Keranjang @if ($cartCount = app(App\Services\Cart::class)->count())({{ $cartCount }})@endif</x-nav-item>
                    @endif
                    @auth
                        <x-nav-item route="dashboard" active="dashboard">Dasbor</x-nav-item>
                        @can('book')
                            <x-nav-item route="bookings.index" active="bookings.*">Booking</x-nav-item>
                        @endcan
                        @can('payments.validate')
                            <x-nav-item route="admin.bookings.index" active="admin.bookings.*">Booking</x-nav-item>
                        @elsecan('bookings.view_assigned')
                            <x-nav-item route="bookings.assigned" active="bookings.assigned*">Booking</x-nav-item>
                        @endcan
                        @can('products.manage_own')
                            <x-nav-item route="manage.index" active="manage.*">Produk</x-nav-item>
                        @endcan
                        @can('reports.view')
                            <x-nav-item route="admin.reports.index" active="admin.reports.*">Laporan</x-nav-item>
                        @endcan
                        @can('users.manage')
                            <x-nav-item route="admin.users.index" active="admin.users.*">Pengguna</x-nav-item>
                        @endcan
                        @can('settings.manage')
                            <x-nav-item route="admin.settings.edit" active="admin.settings.*">Pengaturan</x-nav-item>
                        @endcan
                        @can('reports.view')
                            <x-nav-item route="admin.audit.index" active="admin.audit.*">Jejak audit</x-nav-item>
                        @endcan
                    @endauth
                </ul>
                @auth
                    <div class="d-flex align-items-center gap-3">
                        <div class="account">
                            <a href="{{ route('profile.edit') }}">{{ auth()->user()->name }}</a><br>
                            {{ auth()->user()->role->label }}
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn btn-outline-ink btn-sm">Keluar</button>
                        </form>
                    </div>
                @else
                    <div class="d-flex gap-2">
                        <a class="btn btn-outline-ink" href="{{ route('login') }}">Masuk</a>
                        <a class="btn btn-dark" href="{{ route('register') }}">Daftar</a>
                    </div>
                @endauth
            </div>
        </nav>
    </header>

    <main id="konten" @class(['container' => ! $bleed, 'p-0' => $bleed])>
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @error('booking')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
        {{ $slot }}
    </main>

    <footer>
        <div class="container">{{ config('app.name') }}</div>
    </footer>
    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
