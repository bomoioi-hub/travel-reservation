@props(['value', 'label' => 'Dijual'])
<div class="form-check mb-4">
    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $value)>
    <label class="form-check-label" for="is_active">{{ $label }}</label>
</div>
