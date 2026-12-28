@props(['value'])
@inject('settings', App\Services\Settings::class)
<time datetime="{{ $value?->toIso8601String() }}" class="text-nowrap">{{ $settings->formatDateTime($value) }}</time>
