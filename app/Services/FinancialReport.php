<?php

namespace App\Services;

use App\Enums\ReviewStatus;
use App\Models\CancellationRequest;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pemasukan dihitung pada tanggal pembayaran disetujui, dan pembatalan pada tanggal diputuskan.
 * Keduanya bisa jatuh pada periode yang berbeda, sehingga laporan periode lama tidak pernah berubah.
 */
class FinancialReport
{
    private CarbonImmutable $start;

    private CarbonImmutable $end;

    /**
     * @param  string  $from  Y-m-d menurut zona waktu sistem
     * @param  string  $until  Y-m-d, ikut dihitung
     */
    public function __construct(public string $from, public string $until, string $timezone)
    {
        $this->start = CarbonImmutable::parse($from, $timezone)->startOfDay()->utc();
        $this->end = CarbonImmutable::parse($until, $timezone)->addDay()->startOfDay()->utc();
    }

    /**
     * @return Builder<Payment>
     */
    public function payments(): Builder
    {
        return Payment::with('booking.customer')
            ->where('status', ReviewStatus::Approved)
            ->where('reviewed_at', '>=', $this->start)->where('reviewed_at', '<', $this->end)
            ->orderBy('reviewed_at')->orderBy('id');
    }

    /**
     * Pembatalan atas booking yang pembayarannya pernah disetujui, dengan nilai item yang benar-benar batal.
     *
     * @return Builder<CancellationRequest>
     */
    public function cancellations(): Builder
    {
        return CancellationRequest::with(['booking.customer', 'item.operator'])
            ->withSum('cancelledItems as amount', 'subtotal')
            ->where('status', ReviewStatus::Approved)
            ->where('decided_at', '>=', $this->start)->where('decided_at', '<', $this->end)
            ->whereHas('booking.payments', fn (Builder $payments) => $payments->where('status', ReviewStatus::Approved))
            ->orderBy('decided_at')->orderBy('id');
    }

    /**
     * @return array{received: int, received_count: int, cancelled: int, cancelled_count: int, net: int}
     */
    public function summary(): array
    {
        $received = (int) $this->payments()->sum('amount');
        $cancelled = (int) $this->cancelledItems()->sum('subtotal');

        return [
            'received' => $received,
            'received_count' => $this->payments()->count(),
            'cancelled' => $cancelled,
            'cancelled_count' => $this->cancellations()->count(),
            'net' => $received - $cancelled,
        ];
    }

    /**
     * @return Collection<string, array{received: int, cancelled: int, net: int}> dengan kunci jenis produk
     */
    public function byProductType(): Collection
    {
        return $this->breakdown(fn (QueryBuilder $items) => $items->select('bookable_type as label')->groupBy('bookable_type'))
            ->sortKeys();
    }

    /**
     * @return Collection<string, array{received: int, cancelled: int, net: int}> dengan kunci ID operator
     */
    public function byOperator(): Collection
    {
        return $this->breakdown(fn (QueryBuilder $items) => $items->select('operator_id as label')->groupBy('operator_id'))
            ->sortByDesc('net');
    }

    /**
     * @param  callable(QueryBuilder): QueryBuilder  $group
     * @return Collection<array-key, array{received: int, cancelled: int, net: int}>
     */
    private function breakdown(callable $group): Collection
    {
        $sum = fn (QueryBuilder $items): Collection => $group($items)->selectRaw('SUM(subtotal) as total')->pluck('total', 'label');
        $received = $sum(DB::table('booking_items')->whereIn('booking_id', $this->payments()->reorder()->select('booking_id')->toBase()));
        $cancelled = $sum($this->cancelledItems());

        return $received->keys()->merge($cancelled->keys())->unique()->mapWithKeys(fn (int|string $label): array => [$label => [
            'received' => (int) ($received[$label] ?? 0),
            'cancelled' => (int) ($cancelled[$label] ?? 0),
            'net' => (int) ($received[$label] ?? 0) - (int) ($cancelled[$label] ?? 0),
        ]]);
    }

    private function cancelledItems(): QueryBuilder
    {
        return DB::table('booking_items')->whereIn('cancellation_request_id', $this->cancellations()->reorder()->select('id')->toBase());
    }
}
