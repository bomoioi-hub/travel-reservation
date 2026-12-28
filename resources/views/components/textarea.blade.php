@props(['name', 'label', 'value' => null, 'rows' => 3])
<div class="mb-3">
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-info" @enderror
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @error($name)<div class="invalid-feedback" id="{{ $name }}-info">{{ $message }}</div>@enderror
</div>
