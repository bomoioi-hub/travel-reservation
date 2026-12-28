@props(['value'])
<span @class(['state', 'state-on' => $value, 'state-off' => ! $value])>{{ $value ? 'Dijual' : 'Tidak dijual' }}</span>
