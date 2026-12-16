<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 18mm 12mm 18mm 12mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10.5px;
            color: #222;
            margin: 0;
        }
        .header {
            border-bottom: 2px solid #333;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #111;
        }
        .report-title {
            font-size: 13px;
            font-weight: bold;
            margin-top: 2px;
            color: #444;
        }
        .meta {
            font-size: 9.5px;
            color: #666;
            margin-top: 4px;
        }
        .filters-box {
            background: #f8f9fa;
            border: 1px solid #ddd;
            padding: 6px 8px;
            margin-bottom: 10px;
            font-size: 9.5px;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .summary-table td {
            border: 1px solid #ddd;
            padding: 6px 8px;
            background: #fdfdfd;
        }
        .summary-label {
            font-size: 8.5px;
            color: #666;
            text-transform: uppercase;
        }
        .summary-value {
            font-size: 12px;
            font-weight: bold;
            margin-top: 2px;
        }
        table.report-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.report-table th,
        table.report-table td {
            border: 1px solid #ccc;
            padding: 5px 6px;
            text-align: left;
            vertical-align: top;
        }
        table.report-table th {
            background: #eef0f4;
            font-weight: bold;
        }
        .footer {
            position: fixed;
            bottom: -12mm;
            left: 0;
            right: 0;
            font-size: 9px;
            color: #666;
            text-align: right;
        }
        .page-number:before {
            content: "Page " counter(page);
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-name">{{ $companyName }}</div>
        <div class="report-title">{{ $title }}</div>
        <div class="meta">Generated on: {{ $generatedAt }}</div>
    </div>

    @if(!empty($appliedFilters))
        <div class="filters-box">
            <strong>Applied Filters:</strong>
            {{ implode(' | ', $appliedFilters) }}
        </div>
    @endif

    @if(!empty($summaryCards))
        <table class="summary-table">
            <tr>
                @foreach($summaryCards as $label => $value)
                    <td>
                        <div class="summary-label">{{ $label }}</div>
                        <div class="summary-value">{{ $value }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    <table class="report-table">
        <thead>
            <tr>
                @foreach($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ (string) $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ max(1, count($headers)) }}" style="text-align:center;color:#666;padding:12px;">
                        No records found for the selected filters.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <span class="page-number"></span>
    </div>
</body>
</html>
