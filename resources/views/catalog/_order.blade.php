@if ($available > 0)
    <span class="text-secondary">Sisa {{ $available }} {{ $unit }}</span>
@else
    <span class="state state-off">Habis</span>
@endif
