@php($role = $user->roleName())
<x-layout title="Profil">
    <h1 class="mb-4">Profil</h1>
    <div class="row gx-lg-5 gy-5">
        <section class="col-lg-6">
            <h2 class="mb-3">Data diri</h2>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf @method('PUT')
                <x-field name="name" label="Nama lengkap" :value="$user->name" autocomplete="name" maxlength="255" required />
                <x-field name="email_tampil" label="Email" :value="$user->email" :hint="$role === App\Enums\RoleName::Owner ? 'Ganti email lewat halaman Pengguna.' : 'Hubungi Owner untuk mengganti email.'" disabled />
                @if ($role !== App\Enums\RoleName::Owner)
                    <x-field name="phone" label="Nomor telepon" type="tel" :value="$profile?->phone" autocomplete="tel" maxlength="30" required />
                @endif
                @if ($role === App\Enums\RoleName::Customer)
                    <div class="mb-3">
                        <label class="form-label" for="address">Alamat</label>
                        <textarea id="address" name="address" rows="3" maxlength="500" autocomplete="street-address" @class(['form-control', 'is-invalid' => $errors->has('address')])>{{ old('address', $profile?->address) }}</textarea>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endif
                <button class="btn btn-primary">Simpan profil</button>
            </form>
        </section>
        <section class="col-lg-6">
            <h2 class="mb-3">Ganti password</h2>
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf @method('PUT')
                <x-field name="current_password" label="Password saat ini" type="password" bag="password" autocomplete="current-password" required />
                <x-field name="password" label="Password baru" type="password" bag="password" autocomplete="new-password" hint="Minimal 8 karakter, memuat huruf dan angka." required />
                <x-field name="password_confirmation" label="Ulangi password baru" type="password" bag="password" autocomplete="new-password" required />
                <button class="btn btn-primary">Ganti password</button>
            </form>
        </section>
    </div>
</x-layout>
