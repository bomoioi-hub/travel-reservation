@props(['value'])
<span class="text-nowrap">{{ $value < 0 ? '-' : '' }}Rp{{ number_format(abs($value), 0, ',', '.') }}</span>