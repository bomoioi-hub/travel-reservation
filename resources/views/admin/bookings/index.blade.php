<x-layout title="Booking">
    <h1 class="mb-4">Booking</h1>
    <form class="row g-2 mb-4" method="GET" role="search">
        <div class="col-md-5"><label class="visually-hidden" for="cari">Cari kode atau customer</label><input class="form-control" id="cari" name="cari" type="search" placeholder="Cari kode atau customer" value="{{ $search }}"></div>
        <div class="col-md-3"><label class="visually-hidden" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">Semua status</option>
                @foreach (App\Enums\BookingStatus::cases() as $case)<option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>@endforeach
            </select></div>
        <div class="col-md-2 d-flex align-items-center"><div class="form-check"><input class="form-check-input" type="checkbox" id="pembatalan" name="pembatalan" value="1" @checked($onlyCancellations)><label class="form-check-label" for="pembatalan">Minta batal</label></div></div>
        <div class="col-md-2"><button class="btn btn-outline-ink w-100 h-100">Cari</button></div>
    </form>
    @if ($bookings->isEmpty())
        <p class="lead-text">Tidak ada booking yang cocok.</p>
    @else
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Booking</th><th>Customer</th><th>Total</th><th>Dibuat</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($bookings as $booking)
                    <tr>
                        <td><a href="{{ route('admin.bookings.show', $booking) }}"><strong>{{ $booking->code }}</strong></a><br><span class="text-secondary">{{ $booking->items->count() }} produk</span></td>
                        <td>{{ $booking->customer->name }}</td>
                        <td><x-rupiah :value="$booking->total" /></td>
                        <td><x-waktu :value="$booking->created_at" /></td>
                        <td><x-status :value="$booking->status" />@if ($booking->has_pending_cancellation)<br><span class="state state-off">Minta batal</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $bookings->links() }}
    @endif
</x-layout>
