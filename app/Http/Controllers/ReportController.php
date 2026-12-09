<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        $filters = $this->validatedFilters($request);
        $metrics = $reports->getDashboardMetrics(
            $filters['start_date'],
            $filters['end_date'],
            $filters['court_type'],
        );

        $transactions = $reports->verifiedTransactions(
            $filters['start_date'],
            $filters['end_date'],
            $filters['court_type'],
        )
            ->latest('paid_at')
            ->paginate(20)
            ->withQueryString();

        return view('reports.index', [
            'filters' => $filters,
            'metrics' => $metrics,
            'transactions' => $transactions,
            'exportUrl' => route('reports.export', $filters),
            'periodLabel' => Carbon::parse($filters['start_date'])
                ->locale('id')
                ->translatedFormat('d F Y')
                .' - '
                .Carbon::parse($filters['end_date'])->locale('id')->translatedFormat('d F Y'),
        ]);
    }

    public function export(Request $request, ReportService $reports): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $transactions = $reports->verifiedTransactions(
            $filters['start_date'],
            $filters['end_date'],
            $filters['court_type'],
        )->orderBy('paid_at')->get();
        $filename = sprintf('laporan-sportvenue-%s-%s.csv', $filters['start_date'], $filters['end_date']);

        return response()->streamDownload(static function () use ($transactions): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat membuka stream ekspor CSV.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Kode Pembayaran',
                'Kode Booking',
                'Tanggal Pembayaran',
                'Nama Member',
                'Cabang Olahraga',
                'Jenis Pembayaran',
                'Nominal',
                'Status',
            ]);

            $safeCell = static fn (string $value): string => preg_match('/^[\s]*[=+\-@]/u', $value) === 1
                ? "'".$value
                : $value;

            foreach ($transactions as $payment) {
                fputcsv($output, [
                    $safeCell($payment->payment_code),
                    $safeCell($payment->booking->booking_code),
                    $payment->paid_at?->format('Y-m-d H:i:s') ?? '',
                    $safeCell($payment->booking->user->name),
                    $safeCell(ucfirst($payment->booking->court->type)),
                    $safeCell($payment->payment_type),
                    number_format((float) $payment->amount, 2, '.', ''),
                    $safeCell($payment->status),
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{start_date: string, end_date: string, court_type: ?string}
     */
    private function validatedFilters(Request $request): array
    {
        $today = now(config('app.timezone', 'Asia/Jakarta'))->toDateString();
        $filters = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'court_type' => ['nullable', 'in:futsal,badminton,padel'],
        ], [
            'start_date.date_format' => 'Tanggal awal harus menggunakan format YYYY-MM-DD.',
            'end_date.date_format' => 'Tanggal akhir harus menggunakan format YYYY-MM-DD.',
            'court_type.in' => 'Pilih cabang olahraga yang tersedia.',
        ]);

        $startDate = $filters['start_date'] ?? Carbon::parse($today)->startOfMonth()->toDateString();
        $endDate = $filters['end_date'] ?? $today;

        if ($startDate > $endDate) {
            abort(422, 'Tanggal awal laporan tidak boleh melewati tanggal akhir.');
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'court_type' => $filters['court_type'] ?? null,
        ];
    }
}
