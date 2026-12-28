<x-layout title="Laporan keuangan">
    <h1>Laporan keuangan</h1>
    <p class="lead-text mb-4">Pembayaran dihitung pada tanggal disetujui, pembatalan pada tanggal diputuskan.</p>
    <form class="row g-3 align-items-end mb-5" method="GET">
        <div class="col-6 col-md-3"><label class="form-label" for="dari">Dari</label><input class="form-control" id="dari" name="dari" type="date" value="{{ $report->from }}" required></div>
        <div class="col-6 col-md-3"><label class="form-label" for="sampai">Sampai</label><input class="form-control" id="sampai" name="sampai" type="date" value="{{ $report->until }}" required></div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Tampilkan</button></div>
        <div class="col-md-3"><a class="btn btn-outline-ink w-100" href="{{ route('admin.reports.export', ['dari' => $report->from, 'sampai' => $report->until]) }}">Unduh CSV</a></div>
    </form>

    <dl class="facts fs-5 mb-5">
        <dt>Pembayaran diterima</dt><dd><x-rupiah :value="$summary['received']" /> <span class="fw-normal text-secondary">({{ $summary['received_count'] }} booking)</span></dd>
        <dt>Dibatalkan sesudah dibayar</dt><dd><x-rupiah :value="$summary['cancelled']" /> <span class="fw-normal text-secondary">({{ $summary['cancelled_count'] }} pengajuan)</span></dd>
        <dt>Bersih</dt><dd class="fs-3"><x-rupiah :value="$summary['net']" /></dd>
    </dl>

    @if ($summary['received_count'] === 0 && $summary['cancelled_count'] === 0)
        <p class="lead-text">Tidak ada pembayaran atau pembatalan pada periode ini.</p>
    @else
        <div class="row gx-lg-5 gy-5 mb-5">
            <section class="col-lg-6">
                <h2 class="mb-3">Per jenis produk</h2>
                @include('admin.reports._breakdown', ['heading' => 'Jenis', 'rows' => $types, 'names' => ['flight' => 'Penerbangan', 'room_type' => 'Hotel', 'tour_departure' => 'Tur']])
            </section>
            <section class="col-lg-6">
                <h2 class="mb-3">Per operator</h2>
                @include('admin.reports._breakdown', ['heading' => 'Operator', 'rows' => $operators, 'names' => $operatorNames])
            </section>
        </div>

        @if ($payments->isNotEmpty())
            <h2 class="mb-3">Pembayaran diterima</h2>
            <div class="table-responsive"><table class="table">
                <thead><tr><th>Disetujui</th><th>Booking</th><th>Customer</th><th class="text-end">Jumlah</th></tr></thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td><x-waktu :value="$payment->reviewed_at" /></td>
                            <td><a href="{{ route('admin.bookings.show', $payment->booking) }}">{{ $payment->booking->code }}</a></td>
                            <td>{{ $payment->booking->customer->name }}</td>
                            <td class="text-end"><x-rupiah :value="$payment->amount" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            {{ $payments->links() }}
        @endif

        @if ($cancellations->isNotEmpty())
            <h2 class="mt-5 mb-3">Pembatalan</h2>
            <div class="table-responsive"><table class="table">
                <thead><tr><th>Diputuskan</th><th>Booking</th><th>Diajukan oleh</th><th>Customer</th><th class="text-end">Jumlah</th></tr></thead>
                <tbody>
                    @foreach ($cancellations as $cancellation)
                        <tr>
                            <td><x-waktu :value="$cancellation->decided_at" /></td>
                            <td><a href="{{ route('admin.bookings.show', $cancellation->booking) }}">{{ $cancellation->booking->code }}</a></td>
                            <td>{{ $cancellation->isFromOperator() ? 'Operator, '.$cancellation->item->operator->name : 'Customer' }}</td>
                            <td>{{ $cancellation->booking->customer->name }}</td>
                            <td class="text-end"><x-rupiah :value="(int) $cancellation->amount" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <p class="lead-text">Angka ini nilai produk yang dibatalkan. Besar dana yang benar-benar dikembalikan tidak dicatat di aplikasi.</p>
        @endif
    @endif
</x-layout>
