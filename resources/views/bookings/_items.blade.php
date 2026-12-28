<h2 class="mb-3">Isi booking</h2>
@foreach ($booking->items as $item)
    <article class="offer">
        <div class="offer-main">
            <h3 class="h6 fw-bold">{{ $item->description }}</h3>
            @if ($item->isCancelled())<p class="state state-off">Dibatalkan</p>@endif
            <p><x-periode :mulai="$item->starts_on" :selesai="$item->ends_on" /></p>
            <p class="mb-0">{{ $item->guests->pluck('name')->join(', ') }}</p>
            @if ($showOperator ?? false)<p class="mb-0 text-secondary">Operator: {{ $item->operator->name }}</p>@endif
        </div>
        <div class="offer-side"><strong class="price"><x-rupiah :value="$item->subtotal" /></strong><span class="text-secondary">{{ $item->quantity }} x <x-rupiah :value="$item->unit_price" /></span></div>
    </article>
@endforeach
<p class="fs-5">Total <strong><x-rupiah :value="$booking->total" /></strong></p>
@if (($cancelledAmount = $booking->cancelledAmount()) > 0)
    <p>Nilai yang dibatalkan <strong><x-rupiah :value="$cancelledAmount" /></strong><br>Nilai yang masih berlaku <strong><x-rupiah :value="$booking->total - $cancelledAmount" /></strong></p>
@endif
