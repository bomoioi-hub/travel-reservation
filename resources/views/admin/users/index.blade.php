<x-layout title="Pengguna">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="mb-0">Pengguna</h1>
        <a class="btn btn-primary" href="{{ route('admin.users.create') }}">Tambah pengguna</a>
    </div>
    @error('status')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
    <form class="row g-2 mb-4" method="GET" role="search">
        <div class="col-md-5">
            <label class="visually-hidden" for="cari">Cari nama atau email</label>
            <input class="form-control" id="cari" name="cari" type="search" placeholder="Cari nama atau email" value="{{ $search }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="visually-hidden" for="peran">Peran</label>
            <select class="form-select" id="peran" name="peran">
                <option value="">Semua peran</option>
                @foreach (App\Enums\RoleName::cases() as $case)
                    <option value="{{ $case->value }}" @selected($role === $case)>{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="visually-hidden" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">Semua status</option>
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-outline-ink w-100 h-100">Cari</button></div>
    </form>
    @if ($users->isEmpty())
        <p class="lead-text">Tidak ada pengguna yang cocok. <a href="{{ route('admin.users.index') }}">Tampilkan semua</a></p>
    @else
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th scope="col">Nama</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col">Terdaftar</th><th scope="col"><span class="visually-hidden">Tindakan</span></th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td><strong>{{ $user->name }}</strong><br><span class="text-secondary">{{ $user->email }}</span></td>
                            <td>{{ $user->role->label }}</td>
                            <td><span @class(['state', 'state-on' => $user->is_active, 'state-off' => ! $user->is_active])>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td><x-waktu :value="$user->created_at" /></td>
                            <td>
                                <div class="d-flex justify-content-end gap-2">
                                    @unless (auth()->user()->is($user))
                                        <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm btn-link" aria-label="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $user->name }}">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                    @endunless
                                    <a class="btn btn-sm btn-outline-ink" href="{{ route('admin.users.edit', $user) }}" aria-label="Ubah {{ $user->name }}">Ubah</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    @endif
</x-layout>
