<x-layout title="Atur ulang password">
    <div class="form-narrow">
        <h1 class="mb-4">Atur ulang password</h1>
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" label="Email" type="email" :value="$email" autocomplete="username" required />
            <x-field name="password" label="Password baru" type="password" autocomplete="new-password" hint="Minimal 8 karakter, memuat huruf dan angka." required autofocus />
            <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" required />
            <button class="btn btn-primary w-100">Simpan password</button>
        </form>
    </div>
</x-layout>
