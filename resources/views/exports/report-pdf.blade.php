<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $dataset['title'] }} - {{ $companyName }}</title>
    <style>
        * { box-sizing: border-box; font-family: DejaVu Sans, Arial, sans-serif; }
        body { margin: 20px; color: #172B3A; font-size: 11px; background: #fff; }
        .header { display: table; width: 100%; border-bottom: 3px solid #D04A0A; padding-bottom: 12px; margin-bottom: 14px; }
        .header-left { display: table-cell; vertical-align: middle; }
        .header-right { display: table-cell; text-align: right; vertical-align: middle; color: #64748B; font-size: 10px; }
        .brand { display: inline-block; background: #12334F; color: #fff; padding: 6px 12px; border-radius: 6px; font-weight: bold; font-size: 13px; letter-spacing: 0.5px; }
        .title { font-size: 16px; font-weight: bold; color: #12334F; margin: 8px 0 3px; }
        .meta { color: #64748B; font-size: 10px; }
        .summary-grid { display: table; width: 100%; margin-bottom: 14px; border-collapse: separate; border-spacing: 8px 0; }
        .summary-box { display: table-cell; background: #F4F6F7; border: 1px solid #E5E9ED; border-radius: 6px; padding: 8px 10px; }
        .summary-label { font-size: 9px; color: #64748B; text-transform: uppercase; }
        .summary-value { font-size: 12px; font-weight: bold; color: #12334F; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th { border: 1px solid #D5DDE4; background: #12334F; color: #FFFFFF; text-align: left; padding: 7px 6px; font-size: 9.5px; font-weight: bold; }
        table.data td { border: 1px solid #D5DDE4; padding: 6px; font-size: 9.5px; color: #172B3A; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #F9FAFB; }
        .text-right { text-align: right; }
        .footer { margin-top: 16px; padding-top: 8px; border-top: 1px solid #E5E9ED; font-size: 9px; color: #64748B; display: table; width: 100%; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 10px; }
        }
    </style>
</head>
<body>
    @if(!empty($isPrint))
        <div class="no-print" style="margin-bottom: 14px; display: flex; gap: 8px;">
            <button onclick="window.print()" style="background:#D04A0A;color:#fff;border:none;padding:8px 16px;border-radius:8px;cursor:pointer;font-weight:600;">Cetak / Print</button>
            <button onclick="window.close()" style="background:#F4F6F7;color:#172B3A;border:1px solid #E5E9ED;padding:8px 16px;border-radius:8px;cursor:pointer;">Tutup</button>
        </div>
    @endif

    <div class="header">
        <div class="header-left">
            <span class="brand">VODA TRIP</span>
            <div class="title">{{ $dataset['title'] }}</div>
            <div class="meta">Periode: {{ $dataset['period_label'] }} · Total Data: {{ count($dataset['rows']) }}</div>
        </div>
        <div class="header-right">
            <div><strong>{{ $companyName }}</strong></div>
            <div>{{ $companyWebsite }} · {{ $companyEmail }}</div>
            <div>Tanggal Export: {{ $exportDate }}</div>
        </div>
    </div>

    @if(!empty($dataset['summary']))
        <div class="summary-grid">
            @foreach($dataset['summary'] as $label => $value)
                <div class="summary-box">
                    <div class="summary-label">{{ $label }}</div>
                    <div class="summary-value">{{ $value }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <table class="data">
        <thead>
            <tr>
                @foreach($dataset['headers'] as $idx => $header)
                    <th class="{{ in_array($idx, $dataset['currency_columns'], true) ? 'text-right' : '' }}">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($dataset['rows'] as $row)
                <tr>
                    @foreach($row as $idx => $cell)
                        @php $isCurr = in_array($idx, $dataset['currency_columns'], true); @endphp
                        <td class="{{ $isCurr ? 'text-right' : '' }}">
                            {{ $isCurr && is_numeric($cell) ? \App\Support\Format::rupiah($cell) : $cell }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($dataset['headers']) }}" style="text-align:center; padding: 16px; color:#64748B;">
                        Tidak ada data pada periode yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <div style="display:table-cell;">VODA TRIP · Business Management System</div>
        <div style="display:table-cell; text-align:right;">Dicetak pada {{ $exportDate }}</div>
    </div>
</body>
</html>
