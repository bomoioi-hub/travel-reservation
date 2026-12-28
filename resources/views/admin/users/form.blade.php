@php
    $isOwnAccount = $user->exists && auth()->user()->is($user);
    $selectedRole = old('role', $user->role?->name ?? App\Enums\RoleName::Customer->value);
    $operatorRoles = array_column(App\Enums\RoleName::operators(), 'value');
@endphp
<x-layout :title="$user->exists ? 'Ubah pengguna' : 'Tambah pengguna'">
    <h1 class="mb-4">{{ $user->exists ? 'Ubah pengguna' : 'Tambah pengguna' }}</h1>
    <form class="form-medium" method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <x-field name="name" label="Nama lengkap" :value="$user->name" maxlength="255" autocomplete="off" required />
        <x-field name="email" label="Email" type="email" :value="$user->email" maxlength="255" autocomplete="off" required />
        <div class="mb-3">
            <label class="form-label" for="role">Peran</label>
            <select id="role" name="role" @class(['form-select', 'is-invalid' => $errors->has('role')])>
                @foreach (App\Enums\RoleName::cases() as $case)
                    @continue($isOwnAccount && $case->value !== $user->role->name)
                    <option value="{{ $case->value }}" @selected($selectedRole === $case->value)>{{ $case->label() }}</option>
                @endforeach
            </select>
            @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @if ($isOwnAccount)<div class="form-text">Peran akun sendiri tidak dapat diubah.</div>@endif
        </div>
        <div id="company-field" data-roles='@json($operatorRoles)'>
            <x-field name="company_name" label="Nama perusahaan" :value="$profile?->company_name" maxlength="150" hint="Wajib untuk operator." />
        </div>
        <div id="phone-field">
            <x-field name="phone" label="Nomor telepon" type="tel" :value="$profile?->phone" maxlength="30" />
        </div>
        <x-field name="password" :label="$user->exists ? 'Password baru' : 'Password awal'" type="password" autocomplete="new-password"
            :hint="$user->exists ? 'Kosongkan jika tidak diganti.' : 'Minimal 8 karakter, memuat huruf dan angka.'" :required="! $user->exists" />
        <x-field name="password_confirmation" label="Ulangi password" type="password" autocomplete="new-password" :required="! $user->exists" />
        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary">{{ $user->exists ? 'Simpan pengguna' : 'Tambah pengguna' }}</button>
            <a class="btn btn-link" href="{{ route('admin.users.index') }}">Batal</a>
        </div>
    </form>
    <script>
        const role = document.getElementById('role');
        const company = document.getElementById('company-field');
        const phone = document.getElementById('phone-field');
        const operatorRoles = JSON.parse(company.dataset.roles);
        const syncFields = () => {
            company.hidden = !operatorRoles.includes(role.value);
            phone.hidden = role.value === 'owner';
        };
        role.addEventListener('change', syncFields);
        syncFields();
    </script>
</x-layout>
