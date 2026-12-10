<?php

namespace App\Http\Controllers;

use App\Exports\MixingRoomDashboardExport;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class MixingDashboardController extends Controller
{
    public function index()
    {
        $defaultMonth = now()->format('Y-m');
        $defaultStart = now()->startOfMonth()->format('Y-m-d');
        $defaultEnd = now()->format('Y-m-d');

        return view('lab.dashboard_mixing', compact('defaultMonth', 'defaultStart', 'defaultEnd'));
    }

    /**
     * Resolve start/end dates & previous comparison period from either Month or Date Range mode.
     *
     * @return array{start: Carbon, end: Carbon, prevStart: Carbon, prevEnd: Carbon, label: string, area: string}
     */
    private function resolvePeriod(Request $request): array
    {
        $mode = $request->query('filter_mode', 'month');
        $area = strtoupper(trim((string) $request->query('area', 'ALL')));

        if ($mode === 'range' && $request->filled('start_date') && $request->filled('end_date')) {
            $start = Carbon::parse($request->query('start_date'))->startOfDay();
            $end = Carbon::parse($request->query('end_date'))->endOfDay();
            if ($end->lt($start)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }
            $days = max(1, (int) $start->diffInDays($end) + 1);
            $prevEnd = $start->copy()->subSecond();
            $prevStart = $start->copy()->subDays($days)->startOfDay();
            $label = $start->format('d M Y') . ' — ' . $end->format('d M Y');
        } else {
            $monthStr = $request->query('month', now()->format('Y-m'));
            try {
                $base = Carbon::createFromFormat('Y-m', $monthStr);
            } catch (\Throwable $e) {
                $base = now();
            }
            $start = $base->copy()->startOfMonth()->startOfDay();
            $end = $base->copy()->endOfMonth()->endOfDay();
            $prevStart = $base->copy()->subMonthNoOverflow()->startOfMonth()->startOfDay();
            $prevEnd = $base->copy()->subMonthNoOverflow()->endOfMonth()->endOfDay();
            $label = $base->format('F Y');
        }

        return compact('start', 'end', 'prevStart', 'prevEnd', 'label', 'area');
    }

    private function applyAreaFilter($query, string $area, string $column = 'a.line'): void
    {
        if ($area === 'STOCKFIT') {
            $query->where($column, 'like', '%LINE%');
        } elseif ($area === 'B1') {
            $query->where($column, 'like', '%B1%');
        } elseif ($area === 'B2') {
            $query->where($column, 'like', '%B2%');
        }
    }

    private function applyWasteAreaFilter($query, string $area): void
    {
        if ($area === 'STOCKFIT') {
            $query->where('w.area', 'like', '%Stockfit%');
        } elseif ($area === 'B1') {
            $query->where('w.area', 'like', '%Building-1%');
        } elseif ($area === 'B2') {
            $query->where('w.area', 'like', '%Building-2%');
        }
    }

    private function deduplicatedDbSubquery()
    {
        return DB::table('chemical___databases')
            ->selectRaw('code_chemical, model, MAX(supplier) AS supplier, MAX(type) AS type, MAX(adhesive_kind) AS adhesive_kind')
            ->groupBy('code_chemical', 'model');
    }

    private function buildReportPayload(Request $request): array
    {
        $p = $this->resolvePeriod($request);
        $start = $p['start'];
        $end = $p['end'];
        $prevStart = $p['prevStart'];
        $prevEnd = $p['prevEnd'];
        $area = $p['area'];

        // 1. KPI: Current & Previous Period Mixing
        $currQuery = DB::table('chemical___moves as a')
            ->whereBetween('a.created_at', [$start, $end]);
        $this->applyAreaFilter($currQuery, $area);

        $currStats = $currQuery->selectRaw("
            COUNT(*) AS total_batches,
            COALESCE(SUM(COALESCE(TRY_CAST(a.gram AS FLOAT), 0)), 0) AS total_gram,
            SUM(CASE WHEN a.status = 'Done' AND a.expired_at IS NOT NULL AND a.updated_at <= a.expired_at THEN 1 ELSE 0 END) AS on_time_count,
            SUM(CASE WHEN a.status = 'Done' AND a.expired_at IS NOT NULL AND a.updated_at > a.expired_at THEN 1 ELSE 0 END) AS expired_done_count,
            SUM(CASE WHEN a.status = 'Not Yet' AND a.expired_at IS NOT NULL AND a.expired_at < GETDATE() THEN 1 ELSE 0 END) AS expired_open_count,
            SUM(CASE WHEN a.expired_at IS NOT NULL AND (a.status = 'Done' OR a.expired_at < GETDATE()) THEN 1 ELSE 0 END) AS evaluated_count
        ")->first();

        $prevQuery = DB::table('chemical___moves as a')
            ->whereBetween('a.created_at', [$prevStart, $prevEnd]);
        $this->applyAreaFilter($prevQuery, $area);

        $prevStats = $prevQuery->selectRaw("
            COUNT(*) AS total_batches,
            COALESCE(SUM(COALESCE(TRY_CAST(a.gram AS FLOAT), 0)), 0) AS total_gram
        ")->first();

        $totalGram = (float) ($currStats->total_gram ?? 0);
        $totalBatches = (int) ($currStats->total_batches ?? 0);
        $prevGram = (float) ($prevStats->total_gram ?? 0);
        $prevBatches = (int) ($prevStats->total_batches ?? 0);

        $gramChangePct = $prevGram > 0 ? round((($totalGram - $prevGram) / $prevGram) * 100, 1) : null;
        $batchChangePct = $prevBatches > 0 ? round((($totalBatches - $prevBatches) / $prevBatches) * 100, 1) : null;

        $onTimeCount = (int) ($currStats->on_time_count ?? 0);
        $expiredCount = (int) ($currStats->expired_done_count ?? 0) + (int) ($currStats->expired_open_count ?? 0);
        $evaluatedCount = (int) ($currStats->evaluated_count ?? 0);
        $complianceRate = $evaluatedCount > 0 ? round(($onTimeCount / $evaluatedCount) * 100, 1) : 100.0;

        // Live Active Teko (status = 'Not Yet', tidak dibatasi tanggal agar selalu real-time)
        $liveQuery = DB::table('chemical___moves as a')->where('a.status', 'Not Yet');
        $this->applyAreaFilter($liveQuery, $area);
        $liveStats = $liveQuery->selectRaw("
            COUNT(*) AS total_active,
            SUM(CASE WHEN a.expired_at IS NOT NULL AND a.expired_at < GETDATE() THEN 1 ELSE 0 END) AS expired_now,
            SUM(CASE WHEN a.expired_at IS NOT NULL AND a.expired_at >= GETDATE() AND a.reminder_at IS NOT NULL AND a.reminder_at <= GETDATE() THEN 1 ELSE 0 END) AS warning_now
        ")->first();

        // Waste KPI
        $wasteQuery = DB::table('chemical___wastes as w')
            ->whereBetween('w.created_at', [$start, $end]);
        $this->applyWasteAreaFilter($wasteQuery, $area);
        $wasteStats = $wasteQuery->selectRaw("
            COUNT(*) AS waste_count,
            COALESCE(SUM(COALESCE(TRY_CAST(w.gram AS FLOAT), 0)), 0) AS waste_gram
        ")->first();

        $wasteGram = (float) ($wasteStats->waste_gram ?? 0);
        $wasteCount = (int) ($wasteStats->waste_count ?? 0);
        $wasteRatioPct = $totalGram > 0 ? round(($wasteGram / $totalGram) * 100, 2) : 0.0;

        // 2.1 Tren Pemakaian Harian (Total, Per Area, & Per Adhesive Kind)
        $dbSub = $this->deduplicatedDbSubquery();
        $trendQuery = DB::table('chemical___moves as a')
            ->leftJoinSub($dbSub, 'b', function ($join) {
                $join->on('a.code_chemical', '=', 'b.code_chemical')
                    ->on('a.model', '=', 'b.model');
            })
            ->whereBetween('a.created_at', [$start, $end]);
        $this->applyAreaFilter($trendQuery, $area);

        $trendRows = $trendQuery->selectRaw("
            CONVERT(varchar(10), a.created_at, 120) AS tgl,
            COUNT(*) AS batches,
            COALESCE(SUM(COALESCE(TRY_CAST(a.gram AS FLOAT), 0)), 0) AS total_gram,
            COALESCE(SUM(CASE WHEN a.line LIKE '%LINE%' THEN COALESCE(TRY_CAST(a.gram AS FLOAT), 0) ELSE 0 END), 0) AS stockfit_gram,
            COALESCE(SUM(CASE WHEN a.line LIKE '%B1%' THEN COALESCE(TRY_CAST(a.gram AS FLOAT), 0) ELSE 0 END), 0) AS b1_gram,
            COALESCE(SUM(CASE WHEN a.line LIKE '%B2%' THEN COALESCE(TRY_CAST(a.gram AS FLOAT), 0) ELSE 0 END), 0) AS b2_gram,
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(b.adhesive_kind, '')) LIKE '%water%' THEN COALESCE(TRY_CAST(a.gram AS FLOAT), 0) ELSE 0 END), 0) AS water_base_gram,
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(b.adhesive_kind, '')) LIKE '%solvent%' THEN COALESCE(TRY_CAST(a.gram AS FLOAT), 0) ELSE 0 END), 0) AS solvent_base_gram
        ")
            ->groupByRaw('CONVERT(varchar(10), a.created_at, 120)')
            ->orderBy('tgl')
            ->get();

        $trend = [
            'dates' => $trendRows->pluck('tgl')->values(),
            'total_gram' => $trendRows->map(fn ($r) => round((float) $r->total_gram, 1))->values(),
            'total_batches' => $trendRows->map(fn ($r) => (int) $r->batches)->values(),
            'stockfit_gram' => $trendRows->map(fn ($r) => round((float) $r->stockfit_gram, 1))->values(),
            'b1_gram' => $trendRows->map(fn ($r) => round((float) $r->b1_gram, 1))->values(),
            'b2_gram' => $trendRows->map(fn ($r) => round((float) $r->b2_gram, 1))->values(),
            'water_base_gram' => $trendRows->map(fn ($r) => round((float) $r->water_base_gram, 1))->values(),
            'solvent_base_gram' => $trendRows->map(fn ($r) => round((float) $r->solvent_base_gram, 1))->values(),
        ];

        // 2.2 Potlife Performance per Line (Top 12 Line)
        $lineQuery = DB::table('chemical___moves as a')
            ->whereBetween('a.created_at', [$start, $end])
            ->whereNotNull('a.line')
            ->where('a.line', '!=', '');
        $this->applyAreaFilter($lineQuery, $area);

        $lineRows = $lineQuery->selectRaw("
            TOP 12
            a.line,
            COUNT(*) AS total_batches,
            SUM(CASE WHEN a.status = 'Done' AND a.reminder_sent_at IS NULL AND (a.expired_at IS NULL OR a.updated_at <= a.expired_at) THEN 1 ELSE 0 END) AS on_time,
            SUM(CASE WHEN a.reminder_sent_at IS NOT NULL AND (a.expired_at IS NULL OR a.updated_at <= a.expired_at) THEN 1 ELSE 0 END) AS warned,
            SUM(CASE WHEN a.expired_at IS NOT NULL AND ((a.status = 'Done' AND a.updated_at > a.expired_at) OR (a.status = 'Not Yet' AND a.expired_at < GETDATE())) THEN 1 ELSE 0 END) AS expired
        ")
            ->groupBy('a.line')
            ->orderByDesc('total_batches')
            ->get();

        $potlifeByLine = [
            'lines' => $lineRows->pluck('line')->values(),
            'on_time' => $lineRows->map(fn ($r) => (int) $r->on_time)->values(),
            'warned' => $lineRows->map(fn ($r) => (int) $r->warned)->values(),
            'expired' => $lineRows->map(fn ($r) => (int) $r->expired)->values(),
        ];

        // 2.5 Konsumsi per Supplier & Type
        $supplierQuery = DB::table('chemical___moves as a')
            ->leftJoinSub($this->deduplicatedDbSubquery(), 'b', function ($join) {
                $join->on('a.code_chemical', '=', 'b.code_chemical')
                    ->on('a.model', '=', 'b.model');
            })
            ->whereBetween('a.created_at', [$start, $end]);
        $this->applyAreaFilter($supplierQuery, $area);

        $supplierRows = $supplierQuery->selectRaw("
            COALESCE(NULLIF(LTRIM(RTRIM(b.supplier)), ''), 'Unknown') AS supplier,
            COUNT(*) AS batches,
            COALESCE(SUM(COALESCE(TRY_CAST(a.gram AS FLOAT), 0)), 0) AS total_gram,
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(b.adhesive_kind, '')) LIKE '%water%' THEN COALESCE(TRY_CAST(a.gram AS FLOAT), 0) ELSE 0 END), 0) AS water_gram,
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(b.adhesive_kind, '')) LIKE '%solvent%' THEN COALESCE(TRY_CAST(a.gram AS FLOAT), 0) ELSE 0 END), 0) AS solvent_gram,
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(b.adhesive_kind, '')) NOT LIKE '%water%' AND LOWER(COALESCE(b.adhesive_kind, '')) NOT LIKE '%solvent%' THEN COALESCE(TRY_CAST(a.gram AS FLOAT), 0) ELSE 0 END), 0) AS other_kind_gram
        ")
            ->groupByRaw("COALESCE(NULLIF(LTRIM(RTRIM(b.supplier)), ''), 'Unknown')")
            ->orderByDesc('total_gram')
            ->limit(10)
            ->get();

        // Detail exact Type Adhesive (PRIMER, CEMENT, PRIMER RUBBER, CLEANER, dll.) per Supplier
        $supplierTypeQuery = DB::table('chemical___moves as a')
            ->leftJoinSub($this->deduplicatedDbSubquery(), 'b', function ($join) {
                $join->on('a.code_chemical', '=', 'b.code_chemical')
                    ->on('a.model', '=', 'b.model');
            })
            ->whereBetween('a.created_at', [$start, $end]);
        $this->applyAreaFilter($supplierTypeQuery, $area);

        $supplierTypeRows = $supplierTypeQuery->selectRaw("
            COALESCE(NULLIF(LTRIM(RTRIM(b.supplier)), ''), 'Unknown') AS supplier,
            COALESCE(NULLIF(LTRIM(RTRIM(b.type)), ''), 'Unknown') AS type_name,
            COALESCE(SUM(COALESCE(TRY_CAST(a.gram AS FLOAT), 0)), 0) AS total_gram
        ")
            ->groupByRaw("COALESCE(NULLIF(LTRIM(RTRIM(b.supplier)), ''), 'Unknown'), COALESCE(NULLIF(LTRIM(RTRIM(b.type)), ''), 'Unknown')")
            ->get();

        $supplierLabels = $supplierRows->pluck('supplier')->values()->all();
        $distinctTypes = $supplierTypeRows
            ->groupBy('type_name')
            ->map(fn ($items) => $items->sum(fn ($x) => (float) $x->total_gram))
            ->sortDesc()
            ->keys()
            ->values()
            ->all();

        $supTypeLookup = [];
        foreach ($supplierTypeRows as $row) {
            $supTypeLookup[$row->type_name][$row->supplier] = round((float) $row->total_gram, 1);
        }

        $supplierTypeSeries = [];
        foreach ($distinctTypes as $typeName) {
            $seriesData = [];
            foreach ($supplierLabels as $supName) {
                $seriesData[] = $supTypeLookup[$typeName][$supName] ?? 0;
            }
            if (array_sum($seriesData) > 0) {
                $supplierTypeSeries[] = [
                    'name' => $typeName,
                    'data' => $seriesData,
                ];
            }
        }

        $typeQuery = DB::table('chemical___moves as a')
            ->leftJoinSub($this->deduplicatedDbSubquery(), 'b', function ($join) {
                $join->on('a.code_chemical', '=', 'b.code_chemical')
                    ->on('a.model', '=', 'b.model');
            })
            ->whereBetween('a.created_at', [$start, $end]);
        $this->applyAreaFilter($typeQuery, $area);

        $typeRows = $typeQuery->selectRaw("
            COALESCE(NULLIF(LTRIM(RTRIM(b.type)), ''), 'Unknown') AS type_name,
            COUNT(*) AS batches,
            COALESCE(SUM(COALESCE(TRY_CAST(a.gram AS FLOAT), 0)), 0) AS total_gram
        ")
            ->groupByRaw("COALESCE(NULLIF(LTRIM(RTRIM(b.type)), ''), 'Unknown')")
            ->orderByDesc('total_gram')
            ->limit(10)
            ->get();

        // 3.1 Deviasi BSOM vs Actual
        $bsomQuery = DB::table('chemical___moves as a')
            ->whereBetween('a.created_at', [$start, $end])
            ->whereNotNull('a.code_chemical_act')
            ->where('a.code_chemical_act', '!=', '-')
            ->where('a.code_chemical_act', '!=', '');
        $this->applyAreaFilter($bsomQuery, $area);

        $bsomDeviations = $bsomQuery
            ->select('a.id', 'a.created_at', 'a.id_barcode', 'a.line', 'a.model', 'a.code_chemical', 'a.code_chemical_act', 'a.gram', 'a.lot_number', 'a.status')
            ->orderByDesc('a.created_at')
            ->limit(50)
            ->get();

        // 3.3 Waste Breakdown (Top Chemical & Trend)
        $wasteChemQuery = DB::table('chemical___wastes as w')
            ->leftJoin('chemical___databases as d', 'w.id_chemical', '=', 'd.id')
            ->whereBetween('w.created_at', [$start, $end]);
        $this->applyWasteAreaFilter($wasteChemQuery, $area);

        $wasteTopChemicals = $wasteChemQuery->selectRaw("
            COALESCE(d.code_chemical, CONCAT('ID#', w.id_chemical)) AS code_chemical,
            COALESCE(d.supplier, '-') AS supplier,
            COALESCE(d.type, '-') AS type_name,
            COUNT(*) AS waste_count,
            COALESCE(SUM(COALESCE(TRY_CAST(w.gram AS FLOAT), 0)), 0) AS total_gram
        ")
            ->groupByRaw("COALESCE(d.code_chemical, CONCAT('ID#', w.id_chemical)), COALESCE(d.supplier, '-'), COALESCE(d.type, '-')")
            ->orderByDesc('total_gram')
            ->limit(10)
            ->get();

        $wasteTrendQuery = DB::table('chemical___wastes as w')
            ->whereBetween('w.created_at', [$start, $end]);
        $this->applyWasteAreaFilter($wasteTrendQuery, $area);

        $wasteTrendRows = $wasteTrendQuery->selectRaw("
            CONVERT(varchar(10), w.created_at, 120) AS tgl,
            COUNT(*) AS waste_count,
            COALESCE(SUM(COALESCE(TRY_CAST(w.gram AS FLOAT), 0)), 0) AS total_gram
        ")
            ->groupByRaw('CONVERT(varchar(10), w.created_at, 120)')
            ->orderBy('tgl')
            ->get();

        return [
            'period' => [
                'start' => $start->format('Y-m-d'),
                'end' => $end->format('Y-m-d'),
                'label' => $p['label'],
                'area' => $area,
            ],
            'kpi' => [
                'total_gram' => round($totalGram, 1),
                'total_kg' => round($totalGram / 1000, 2),
                'total_batches' => $totalBatches,
                'gram_change_pct' => $gramChangePct,
                'batch_change_pct' => $batchChangePct,
                'compliance_rate' => $complianceRate,
                'on_time_count' => $onTimeCount,
                'expired_count' => $expiredCount,
                'evaluated_count' => $evaluatedCount,
                'live_active_total' => (int) ($liveStats->total_active ?? 0),
                'live_warning_count' => (int) ($liveStats->warning_now ?? 0),
                'live_expired_count' => (int) ($liveStats->expired_now ?? 0),
                'waste_gram' => round($wasteGram, 1),
                'waste_kg' => round($wasteGram / 1000, 2),
                'waste_count' => $wasteCount,
                'waste_ratio_pct' => $wasteRatioPct,
            ],
            'trend' => $trend,
            'potlife_by_line' => $potlifeByLine,
            'supplier_breakdown' => [
                'labels' => $supplierRows->pluck('supplier')->values(),
                'grams' => $supplierRows->map(fn ($r) => round((float) $r->total_gram, 1))->values(),
                'batches' => $supplierRows->map(fn ($r) => (int) $r->batches)->values(),
                'type_series' => $supplierTypeSeries,
                'by_kind' => [
                    'water' => $supplierRows->map(fn ($r) => round((float) $r->water_gram, 1))->values(),
                    'solvent' => $supplierRows->map(fn ($r) => round((float) $r->solvent_gram, 1))->values(),
                    'other' => $supplierRows->map(fn ($r) => round((float) $r->other_kind_gram, 1))->values(),
                ],
            ],
            'type_breakdown' => [
                'labels' => $typeRows->pluck('type_name')->values(),
                'grams' => $typeRows->map(fn ($r) => round((float) $r->total_gram, 1))->values(),
                'batches' => $typeRows->map(fn ($r) => (int) $r->batches)->values(),
            ],
            'bsom_deviations' => $bsomDeviations,
            'waste_breakdown' => [
                'top_chemicals' => $wasteTopChemicals,
                'trend_dates' => $wasteTrendRows->pluck('tgl')->values(),
                'trend_grams' => $wasteTrendRows->map(fn ($r) => round((float) $r->total_gram, 1))->values(),
            ],
        ];
    }

    public function data(Request $request): JsonResponse
    {
        return response()->json($this->buildReportPayload($request));
    }

    /**
     * 3.2 LOT Number Traceability Search
     */
    public function traceLot(Request $request): JsonResponse
    {
        $lot = trim((string) $request->query('lot_number', ''));

        if ($lot === '') {
            return response()->json([
                'success' => false,
                'message' => 'Masukkan nomor LOT terlebih dahulu.',
                'moves' => [],
                'wastes' => [],
            ], 422);
        }

        $moves = DB::table('chemical___moves as a')
            ->leftJoinSub($this->deduplicatedDbSubquery(), 'b', function ($join) {
                $join->on('a.code_chemical', '=', 'b.code_chemical')
                    ->on('a.model', '=', 'b.model');
            })
            ->where('a.lot_number', 'like', '%' . $lot . '%')
            ->select(
                'a.id',
                'a.created_at',
                'a.id_barcode',
                'a.line',
                'a.model',
                'a.code_chemical',
                'a.code_chemical_act',
                'a.gram',
                'a.lot_number',
                'a.option',
                'a.status',
                'a.expired_at',
                'b.supplier',
                'b.type'
            )
            ->orderByDesc('a.created_at')
            ->limit(100)
            ->get();

        $wastes = DB::table('chemical___wastes as w')
            ->leftJoin('chemical___databases as d', 'w.id_chemical', '=', 'd.id')
            ->where('w.lot_number', 'like', '%' . $lot . '%')
            ->select(
                'w.id',
                'w.created_at',
                'w.area',
                'w.gram',
                'w.lot_number',
                'w.description',
                'd.code_chemical',
                'd.supplier'
            )
            ->orderByDesc('w.created_at')
            ->limit(50)
            ->get();

        $totalGram = $moves->sum(fn ($m) => is_numeric($m->gram) ? (float) $m->gram : 0);
        $totalWasteGram = $wastes->sum(fn ($w) => is_numeric($w->gram) ? (float) $w->gram : 0);

        return response()->json([
            'success' => true,
            'query' => $lot,
            'summary' => [
                'total_batches' => $moves->count(),
                'total_gram' => round($totalGram, 1),
                'total_kg' => round($totalGram / 1000, 2),
                'unique_lines' => $moves->pluck('line')->filter()->unique()->values(),
                'unique_models' => $moves->pluck('model')->filter()->unique()->values(),
                'waste_count' => $wastes->count(),
                'waste_gram' => round($totalWasteGram, 1),
            ],
            'moves' => $moves,
            'wastes' => $wastes,
        ]);
    }

    /**
     * 3.4 Export Ringkasan Dashboard ke Excel
     */
    public function export(Request $request)
    {
        $payload = $this->buildReportPayload($request);
        $fileName = 'Mixing_Room_Report_' . $payload['period']['start'] . '_to_' . $payload['period']['end'] . '.xlsx';

        return Excel::download(new MixingRoomDashboardExport($payload), $fileName);
    }
}
