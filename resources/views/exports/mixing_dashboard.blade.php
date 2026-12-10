<table>
    <thead>
        <tr>
            <th colspan="6" style="font-weight:bold; font-size:14px;">
                MIXING ROOM REPORTING SUMMARY ({{ $report['period']['label'] }} | Area: {{ $report['period']['area'] }})
            </th>
        </tr>
        <tr>
            <th colspan="6">Periode: {{ $report['period']['start'] }} s/d {{ $report['period']['end'] }}</th>
        </tr>
    </thead>
    <tbody>
        <tr><td colspan="6"></td></tr>
        <tr>
            <th style="font-weight:bold;">KPI</th>
            <th style="font-weight:bold;">Nilai</th>
            <th style="font-weight:bold;">Detail</th>
            <td colspan="3"></td>
        </tr>
        <tr>
            <td>Total Pemakaian Chemical</td>
            <td>{{ $report['kpi']['total_kg'] }} kg</td>
            <td>{{ number_format($report['kpi']['total_gram'], 1) }} gram ({{ $report['kpi']['total_batches'] }} batch)</td>
            <td colspan="3"></td>
        </tr>
        <tr>
            <td>Potlife Compliance Rate</td>
            <td>{{ $report['kpi']['compliance_rate'] }}%</td>
            <td>On-Time: {{ $report['kpi']['on_time_count'] }} batch</td>
            <td colspan="3"></td>
        </tr>
        <tr>
            <td>Total Adhesive Waste</td>
            <td>{{ $report['kpi']['waste_kg'] }} kg</td>
            <td>{{ number_format($report['kpi']['waste_gram'], 1) }} gram ({{ $report['kpi']['waste_count'] }} record, Ratio {{ $report['kpi']['waste_ratio_pct'] }}%)</td>
            <td colspan="3"></td>
        </tr>

        <tr><td colspan="6"></td></tr>
        <tr><th colspan="6" style="font-weight:bold;">KONSUMSI PER SUPPLIER</th></tr>
        <tr>
            <th style="font-weight:bold;">Supplier</th>
            <th style="font-weight:bold;">Total Gram</th>
            <th style="font-weight:bold;">Total Kg</th>
            <th style="font-weight:bold;">Jumlah Batch</th>
            <td colspan="2"></td>
        </tr>
        @foreach ($report['supplier_breakdown']['labels'] as $i => $sup)
            <tr>
                <td>{{ $sup }}</td>
                <td>{{ $report['supplier_breakdown']['grams'][$i] ?? 0 }}</td>
                <td>{{ round(($report['supplier_breakdown']['grams'][$i] ?? 0) / 1000, 2) }}</td>
                <td>{{ $report['supplier_breakdown']['batches'][$i] ?? 0 }}</td>
                <td colspan="2"></td>
            </tr>
        @endforeach

        <tr><td colspan="6"></td></tr>
        <tr><th colspan="6" style="font-weight:bold;">POTLIFE PERFORMANCE PER LINE (TOP 12)</th></tr>
        <tr>
            <th style="font-weight:bold;">Line</th>
            <th style="font-weight:bold;">On-Time</th>
            <th style="font-weight:bold;">Kena WA Warning</th>
            <td colspan="3"></td>
        </tr>
        @foreach ($report['potlife_by_line']['lines'] as $i => $line)
            <tr>
                <td>{{ $line }}</td>
                <td>{{ $report['potlife_by_line']['on_time'][$i] ?? 0 }}</td>
                <td>{{ $report['potlife_by_line']['warned'][$i] ?? 0 }}</td>
                <td colspan="3"></td>
            </tr>
        @endforeach

        <tr><td colspan="6"></td></tr>
        <tr><th colspan="6" style="font-weight:bold;">WASTE BREAKDOWN (TOP CHEMICAL)</th></tr>
        <tr>
            <th style="font-weight:bold;">Code Chemical</th>
            <th style="font-weight:bold;">Supplier</th>
            <th style="font-weight:bold;">Type</th>
            <th style="font-weight:bold;">Jumlah Record</th>
            <th style="font-weight:bold;">Total Gram</th>
            <td></td>
        </tr>
        @foreach ($report['waste_breakdown']['top_chemicals'] as $w)
            <tr>
                <td>{{ $w->code_chemical }}</td>
                <td>{{ $w->supplier }}</td>
                <td>{{ $w->type_name }}</td>
                <td>{{ $w->waste_count }}</td>
                <td>{{ round((float) $w->total_gram, 1) }}</td>
                <td></td>
            </tr>
        @endforeach

        <tr><td colspan="6"></td></tr>
        <tr><th colspan="6" style="font-weight:bold;">DEVIASI BSOM VS ACTUAL (MAX 50 TERBARU)</th></tr>
        <tr>
            <th style="font-weight:bold;">Tanggal</th>
            <th style="font-weight:bold;">Line</th>
            <th style="font-weight:bold;">Model</th>
            <th style="font-weight:bold;">BSOM Chemical</th>
            <th style="font-weight:bold;">Actual Chemical</th>
            <th style="font-weight:bold;">Gram / LOT</th>
        </tr>
        @foreach ($report['bsom_deviations'] as $dev)
            <tr>
                <td>{{ $dev->created_at }}</td>
                <td>{{ $dev->line }}</td>
                <td>{{ $dev->model }}</td>
                <td>{{ $dev->code_chemical }}</td>
                <td>{{ $dev->code_chemical_act }}</td>
                <td>{{ $dev->gram }}g / LOT {{ $dev->lot_number }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
