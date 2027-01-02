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
        .badge-medium { background: #fef3c7; color: #92400e; }
        .empty { text-align: center; color: #64748b; padding: 12px; }
    </style>
</head>
<body>
    <h2>{{ $companyName }} — Daily AI Quality Calls Follow-up Report</h2>
    <div class="meta">
        Call Date: <strong>{{ ($fromDate ?? $date) === ($toDate ?? $date) ? ($fromDate ?? $date) : (($fromDate ?? $date) . ' to ' . ($toDate ?? $date)) }}</strong> |
        Total Recordings: <strong>{{ $totalRecordings }}</strong> |
        Quality Calls: <strong>{{ $totalQualityCalls }}</strong> |
        Medium Calls: <strong>{{ $totalMediumCalls ?? 0 }}</strong> |
        Failed Calls: <strong>{{ $totalFailedCalls ?? 0 }}</strong> |
        Generated: {{ $generatedAt }}
    </div>

    <div class="summary-box">
        <strong>Next-Day Follow-up Action List:</strong> Includes AI-filtered <strong>Quality</strong> and <strong>Medium</strong> calls grouped employee-wise (Failed calls excluded).
    </div>

    @forelse($employeeSummary as $emp)
        @php $followupList = $emp['followup_calls'] ?? $emp['quality_calls']; @endphp
        <div class="emp-header">
            {{ $emp['employee_name'] }} — {{ $emp['quality_count'] }} Quality, {{ $emp['medium_count'] ?? 0 }} Medium (out of {{ $emp['total_calls'] }} Total Call(s))
        </div>
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 18%;">Customer &amp; Mobile</th>
                    <th style="width: 16%;">Lead / Source / ₹</th>
                    <th style="width: 11%;">Duration / Tier</th>
                    <th style="width: 25%;">AI Call Summary</th>
                    <th style="width: 21%;">Next Follow-up Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($followupList as $i => $rec)
                    @php
                        $qa = $rec->qualityAnalysis;
                        $isMedium = $qa && $qa->quality_tier === \App\Models\CallQualityAnalysis::TIER_MEDIUM;
                    @endphp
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
                        <td>
                            @if($rec->dealer)
                                Dealer Follow-up
                            @else
                                @php
                                    $givenBy = $rec->lead?->dealer?->name ? ('Dealer: ' . $rec->lead->dealer->name) : ($rec->lead?->leadSource?->name ?? 'Direct');
                                    $loanAmt = $rec->lead?->expected_amount ?? $rec->lead?->approved_amount;
                                @endphp
                                <strong>{{ $rec->lead->lead_title ?? '-' }}</strong><br>
                                <small>{{ $givenBy }}</small>@if($loanAmt && (float)$loanAmt > 0)<br><strong>₹{{ number_format((float) $loanAmt, 0) }}</strong>@endif
                            @endif
                        </td>
                        <td>
                            {{ $rec->duration ?? '00:00' }}<br>
                            <span class="badge {{ $isMedium ? 'badge-medium' : '' }}">
                                {{ $isMedium ? 'Medium' : 'Quality' }} ({{ $qa->quality_score ?? 0 }}%)
                            </span>
                        </td>
                        <td>{{ $qa->ai_summary ?? '-' }}</td>
                        <td>{{ $qa->recommended_action ?? 'Follow up tomorrow' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">No quality or medium calls detected for {{ $emp['employee_name'] }} on {{ $date }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @empty
        <div class="empty">No call recordings found for {{ $date }}.</div>
    @endforelse
</body>
</html>
