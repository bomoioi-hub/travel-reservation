@if ($bookings->isEmpty())
    <p class="lead-text">Anda belum memiliki booking. <a href="{{ route('catalog.flights') }}">Cari penerbangan</a></p>
@else
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Booking</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
            @foreach ($bookings as $booking)
                <tr>
                    <td><a href="{{ route('bookings.show', $booking) }}"><strong>{{ $booking->code }}</strong></a><br><span class="text-secondary">{{ str($booking->items->first()?->description)->limit(60) }}@if ($booking->items->count() > 1) dan {{ $booking->items->count() - 1 }} lainnya @endif</span></td>
                    <td><x-rupiah :value="$booking->total" /></td>
                    <td><x-status :value="$booking->status" /></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
