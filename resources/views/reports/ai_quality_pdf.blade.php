<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Daily AI Quality Calls Follow-up Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h2 { margin: 0 0 4px 0; color: #df6b0c; font-size: 18px; }
        .meta { color: #6b7280; margin-bottom: 14px; font-size: 10px; }
        .summary-box { background: #f8fafc; border: 1px solid #e2e8f0; padding: 8px 12px; margin-bottom: 14px; }
        .emp-header { background: #1e293b; color: #ffffff; padding: 6px 10px; font-weight: bold; margin-top: 14px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-weight: bold; font-size: 10px; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 3px; background: #dcfce7; color: #166534; font-weight: bold; font-size: 10px; }
        .empty { text-align: center; color: #64748b; padding: 12px; }
    </style>
</head>
<body>
    <h2>{{ $companyName }} — Daily AI Quality Calls Follow-up Report</h2>
    <div class="meta">
        Call Date: <strong>{{ $date }}</strong> |
        Total Recordings: <strong>{{ $totalRecordings }}</strong> |
        Total Quality Calls: <strong>{{ $totalQualityCalls }}</strong> |
        Generated: {{ $generatedAt }}
    </div>

    <div class="summary-box">
        <strong>Next-Day Follow-up Action List:</strong> Grouped employee-wise so each staff member can follow up on their AI-filtered quality leads tomorrow.
    </div>

    @forelse($employeeSummary as $emp)
        <div class="emp-header">
            {{ $emp['employee_name'] }} — {{ $emp['quality_count'] }} Quality Call(s) out of {{ $emp['total_calls'] }} Total Call(s)
        </div>
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 22%;">Customer &amp; Mobile</th>
                    <th style="width: 15%;">Lead</th>
                    <th style="width: 10%;">Duration / Score</th>
                    <th style="width: 26%;">AI Call Summary</th>
                    <th style="width: 22%;">Next Follow-up Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($emp['quality_calls'] as $i => $rec)
                    @php $qa = $rec->qualityAnalysis; @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            @if($rec->dealer)
                                <strong>{{ $rec->dealer->name }} (Dealer)</strong><br>
                                {{ $rec->dealer->mobile ?? '-' }}
                            @else
                                <strong>{{ $rec->customer->name ?? ($rec->lead->customer_name ?? 'N/A') }}</strong><br>
                                {{ $rec->customer->mobile ?? ($rec->lead->mobile ?? '-') }}
                            @endif
                        </td>
                        <td>{{ $rec->dealer ? 'Dealer Follow-up' : ($rec->lead->lead_title ?? '-') }}</td>
                        <td>
                            {{ $rec->duration ?? '00:00' }}<br>
                            <span class="badge">{{ $qa->quality_score ?? 0 }}%</span>
                        </td>
                        <td>{{ $qa->ai_summary ?? '-' }}</td>
                        <td>{{ $qa->recommended_action ?? 'Follow up tomorrow' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">No quality calls detected for {{ $emp['employee_name'] }} on {{ $date }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @empty
        <div class="empty">No call recordings found for {{ $date }}.</div>
    @endforelse
</body>
</html>
