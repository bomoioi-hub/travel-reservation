@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'bag' => 'default', 'id' => null])
@php
    $id ??= $name;
    $message = $errors->getBag($bag)->first($name);
@endphp
<div class="mb-3">
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    <input
        id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($message || $hint) aria-describedby="{{ $id }}-info" @endif
        @if ($message) aria-invalid="true" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $message]) }}
    >
    @if ($message)
        <div class="invalid-feedback" id="{{ $id }}-info">{{ $message }}</div>
    @elseif ($hint)
        <div class="form-text" id="{{ $id }}-info">{{ $hint }}</div>
    @endif
</div>
