@props(['value'])
@php($date = Carbon\CarbonImmutable::parse($value))
<time datetime="{{ $date->toDateString() }}" class="text-nowrap">{{ $date->translatedFormat('j M Y') }}</time>
