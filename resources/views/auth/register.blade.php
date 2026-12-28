<x-layout title="Daftar">
    <div class="form-narrow">
        <h1 class="mb-4">Daftar</h1>
        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <x-field name="name" label="Nama lengkap" autocomplete="name" maxlength="255" required autofocus />
            <x-field name="email" label="Email" type="email" autocomplete="username" maxlength="255" required />
            <x-field name="phone" label="Nomor telepon" type="tel" autocomplete="tel" maxlength="30" required />
            <x-field name="password" label="Password" type="password" autocomplete="new-password" hint="Minimal 8 karakter, memuat huruf dan angka." required />
            <x-field name="password_confirmation" label="Ulangi password" type="password" autocomplete="new-password" required />
            <button class="btn btn-primary w-100">Daftar</button>
        </form>
        <p class="mt-4">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    </div>
</x-layout>
