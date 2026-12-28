<x-layout title="Lupa password">
    <div class="form-narrow">
        <h1>Lupa password</h1>
        <p class="lead-text mb-4">Masukkan email akun Anda. Kami kirimkan tautan untuk membuat password baru.</p>
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
            <button class="btn btn-primary w-100">Kirim tautan</button>
        </form>
        <p class="mt-4"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
    </div>
</x-layout>
