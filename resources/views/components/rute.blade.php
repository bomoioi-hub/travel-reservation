@props(['flight'])
@inject('settings', App\Services\Settings::class)
@php
    $departs = $flight->departs_at->setTimezone($settings->timezone());
    $arrives = $flight->arrives_at->setTimezone($settings->timezone());
    $minutes = (int) $departs->diffInMinutes($arrives);
    $duration = trim((intdiv($minutes, 60) ? intdiv($minutes, 60).' jam ' : '').($minutes % 60 ? ($minutes % 60).' menit' : ''));
    $zone = App\Services\Settings::TIMEZONES[$settings->timezone()];
@endphp
<div class="route">
    <time class="route-time" datetime="{{ $flight->departs_at->toIso8601String() }}">{{ $departs->format('H.i') }}</time>
    <div class="route-line" aria-hidden="true"></div>
    <time class="route-time route-end" datetime="{{ $flight->arrives_at->toIso8601String() }}">{{ $arrives->format('H.i') }}</time>
    <span class="route-city">{{ $flight->origin }}</span>
    <span class="route-duration">{{ $duration }}</span>
    <span class="route-city route-end">{{ $flight->destination }}</span>
</div>
<p class="text-secondary mt-3 mb-0">{{ $departs->translatedFormat('l, j M Y') }}, waktu {{ $zone }}@if (! $departs->isSameDay($arrives)), tiba {{ $arrives->translatedFormat('j M Y') }}@endif<br>{{ $flight->airline }} {{ $flight->flight_number }}</p>
