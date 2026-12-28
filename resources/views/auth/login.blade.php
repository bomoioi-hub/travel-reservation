<x-layout title="Masuk">
    <div class="form-narrow">
        <h1 class="mb-4">Masuk</h1>
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
            <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
            <div class="d-flex justify-content-between mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" @checked(old('remember'))>
                    <label class="form-check-label" for="remember">Tetap masuk</label>
                </div>
                <a href="{{ route('password.request') }}">Lupa password?</a>
            </div>
            <button class="btn btn-primary w-100">Masuk</button>
        </form>
        <p class="mt-4">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
    </div>
</x-layout>
