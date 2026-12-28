@php($limit = min($available, App\Services\Cart::MAX_QUANTITY))
@if ($available > 0)
    <span class="text-secondary">Sisa {{ $available }} {{ $unit }}</span>
    @if (auth()->guest() || auth()->user()->can('book'))
        <form method="POST" action="{{ route('cart.store') }}" class="d-flex gap-2 mt-2">
            @csrf
            <input type="hidden" name="type" value="{{ $type }}">
            <input type="hidden" name="id" value="{{ $product->id }}">
            @isset($startsOn)
                <input type="hidden" name="starts_on" value="{{ $startsOn }}">
                <input type="hidden" name="ends_on" value="{{ $endsOn }}">
            @endisset
            <select class="form-select w-auto" name="quantity" aria-label="Jumlah {{ $unit }}">
                @for ($number = 1; $number <= $limit; $number++)<option>{{ $number }}</option>@endfor
            </select>
            <button class="btn btn-primary flex-fill">Pilih</button>
        </form>
    @endif
@else
    <span class="state state-off">Habis</span>
@endif
