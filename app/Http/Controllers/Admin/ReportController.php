<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FinancialReport;
use App\Services\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private Settings $settings) {}

    public function index(Request $request): View
    {
        $report = $this->report($request);
        $operators = $report->byOperator();

        return view('admin.reports.index', [
            'report' => $report,
            'summary' => $report->summary(),
            'types' => $report->byProductType(),
            'operators' => $operators,
            'operatorNames' => User::withTrashed()->whereKey($operators->keys())->pluck('name', 'id'),
            'payments' => $report->payments()->paginate(25)->withQueryString(),
            'cancellations' => $report->cancellations()->get(),
        ]);
    }

    /**
     * CSV memakai titik koma dan BOM agar kolomnya langsung terpisah di Excel berbahasa Indonesia.
     */
    public function export(Request $request, AuditLogger $audit): StreamedResponse
    {
        $report = $this->report($request);
        $audit->record('report.exported', "Mengunduh laporan keuangan {$report->from} sampai {$report->until}");

        return response()->streamDownload(function () use ($report): void {
            $file = fopen('php://output', 'w');
            fwrite($file, "\u{FEFF}");
            $this->row($file, ['Tanggal', 'Jenis', 'Kode booking', 'Customer', 'Jumlah (Rp)']);

            foreach ($report->payments()->lazy() as $payment) {
                $this->row($file, [$this->local($payment->reviewed_at), 'Pembayaran', $payment->booking->code, $payment->booking->customer->name, $payment->amount]);
            }

            foreach ($report->cancellations()->lazy() as $cancellation) {
                $this->row($file, [$this->local($cancellation->decided_at), $cancellation->isFromOperator() ? 'Pembatalan operator' : 'Pembatalan customer', $cancellation->booking->code, $cancellation->booking->customer->name, -(int) $cancellation->amount]);
            }

            fclose($file);
        }, "laporan-keuangan-{$report->from}-{$report->until}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function report(Request $request): FinancialReport
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $today = CarbonImmutable::parse($this->settings->today());
        $from = $data['dari'] ?? $today->startOfMonth()->toDateString();
        $until = $data['sampai'] ?? max($from, $today->toDateString());

        // Tanggal yang terbalik ditukar, bukan ditolak.
        return new FinancialReport(min($from, $until), max($from, $until), $this->settings->timezone());
    }

    private function local(CarbonImmutable $value): string
    {
        return $value->setTimezone($this->settings->timezone())->format('Y-m-d H:i');
    }

    /**
     * Teks yang diawali karakter rumus diberi tanda kutip agar tidak dijalankan aplikasi spreadsheet.
     *
     * @param  resource  $file
     * @param  list<string|int>  $values
     */
    private function row($file, array $values): void
    {
        $safe = array_map(fn (string|int $value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'{$value}" : $value, $values);
        fputcsv($file, $safe, ';', '"', '');
    }
}
