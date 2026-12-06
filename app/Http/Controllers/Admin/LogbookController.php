<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LabLogbook;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogbookController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $month = $request->input('month');
        $year = $request->input('year');

        $logbooks = $this->buildFilteredQuery($request)
            ->orderByDesc('entry_at')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total' => LabLogbook::count(),
            'today' => LabLogbook::whereDate('entry_at', Carbon::today())->count(),
            'this_month' => LabLogbook::whereMonth('entry_at', Carbon::now()->month)
                ->whereYear('entry_at', Carbon::now()->year)
                ->count(),
        ];

        $availableYears = range(Carbon::now()->year, 2023);

        return view('admin.logbook.index', compact(
            'logbooks',
            'stats',
            'search',
            'startDate',
            'endDate',
            'month',
            'year',
            'availableYears'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $period = $request->input('period');
        $year = (int) $request->input('year', Carbon::now()->year);
        $month = (int) $request->input('month', Carbon::now()->month);

        if ($period === 'yearly') {
            $request->validate([
                'year' => 'required|integer|min:2020|max:2100',
            ]);
            $query = LabLogbook::whereYear('entry_at', $year);
            $fileName = "logbook_lab_bisnis_digital_tahun_{$year}_".Carbon::now()->format('Ymd_His').'.csv';
        } elseif ($period === 'monthly') {
            $request->validate([
                'year' => 'required|integer|min:2020|max:2100',
                'month' => 'required|integer|min:1|max:12',
            ]);
            $query = LabLogbook::whereYear('entry_at', $year)->whereMonth('entry_at', $month);
            $monthPadded = str_pad((string) $month, 2, '0', STR_PAD_LEFT);
            $fileName = "logbook_lab_bisnis_digital_{$year}_{$monthPadded}_".Carbon::now()->format('Ymd_His').'.csv';
        } else {
            $query = $this->buildFilteredQuery($request);
            $fileName = 'logbook_lab_bisnis_digital_'.Carbon::now()->format('Ymd_His').'.csv';
        }

        $records = $query->orderBy('entry_at', 'asc')->get();

        return response()->streamDownload(function () use ($records) {
            $output = fopen('php://output', 'w');

            // Write UTF-8 BOM so Microsoft Excel correctly reads special characters
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            // CSV Header
            fputcsv($output, [
                'No',
                'Nama Lengkap',
                'NPM / NIP',
                'Keperluan / Aktivitas',
                'Tanggal Kunjungan',
                'Waktu Masuk (WIB)',
                'Dicatat Pada Sistem',
            ]);

            $no = 1;
            foreach ($records as $row) {
                fputcsv($output, [
                    $no++,
                    $row->name,
                    $row->nim ?? '-',
                    $row->purpose,
                    Carbon::parse($row->entry_at)->format('d/m/Y'),
                    Carbon::parse($row->entry_at)->format('H:i:s'),
                    $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-',
                ]);
            }

            fclose($output);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $search = $request->input('search');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $month = $request->input('month');
        $year = $request->input('year');

        $query = LabLogbook::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nim', 'like', "%{$search}%")
                    ->orWhere('purpose', 'like', "%{$search}%");
            });
        }

        if ($startDate) {
            $query->whereDate('entry_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('entry_at', '<=', $endDate);
        }

        if ($month) {
            $query->whereMonth('entry_at', $month);
        }

        if ($year) {
            $query->whereYear('entry_at', $year);
        }

        return $query;
    }
}
