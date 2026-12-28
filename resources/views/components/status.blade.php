@props(['value'])
@php($tone = match ($value) {
    App\Enums\BookingStatus::Confirmed, App\Enums\BookingStatus::Completed, App\Enums\ReviewStatus::Approved => 'state-on',
    App\Enums\BookingStatus::Expired, App\Enums\BookingStatus::Cancelled, App\Enums\ReviewStatus::Rejected => 'state-off',
    default => 'state-wait',
})
<span class="state {{ $tone }}">{{ $value->label() }}</span>