@if (auth()->user()->roleName() === App\Enums\RoleName::Owner)
    <div class="mb-3">
        <label class="form-label" for="operator_id">Operator</label>
        <select id="operator_id" name="operator_id" @class(['form-select', 'is-invalid' => $errors->has('operator_id')]) required>
            <option value="">Pilih operator</option>
            @if ($current && ! $operators->contains($current))
                <option value="{{ $current->id }}" selected>{{ $current->name }} (nonaktif)</option>
            @endif
            @foreach ($operators as $operator)
                <option value="{{ $operator->id }}" @selected((int) old('operator_id', $current?->id) === $operator->id)>{{ $operator->name }}</option>
            @endforeach
        </select>
        @error('operator_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if ($operators->isEmpty())<div class="form-text">Belum ada operator untuk jenis produk ini. <a href="{{ route('admin.users.create') }}">Tambah pengguna</a></div>@endif
    </div>
@endif
