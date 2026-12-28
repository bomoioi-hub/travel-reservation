<x-layout title="Booking">
    <h1 class="mb-4">Booking Anda</h1>
    @include('bookings._table')
    {{ $bookings->links() }}
</x-layout>
