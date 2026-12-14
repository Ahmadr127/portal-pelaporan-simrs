<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keluhan</title>
    <style>
        @page { margin: 26px 30px; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #1f2937; margin: 0; }

        .header { border-bottom: 3px solid #0f766e; padding-bottom: 10px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 17px; color: #0f766e; letter-spacing: .3px; }
        .header p { margin: 2px 0 0; font-size: 9px; color: #6b7280; }
        .meta { margin-top: 8px; width: 100%; }
        .meta td { padding: 2px 12px 2px 0; vertical-align: top; font-size: 9px; }
        .meta .label { color: #6b7280; }
        .meta .value { color: #111827; font-weight: bold; }

        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.data thead th {
            background: #0f766e;
            color: #ffffff;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: .4px;
            padding: 6px 5px;
            text-align: left;
            border: 1px solid #0f766e;
        }
        table.data tbody td {
            padding: 5px;
            border: 1px solid #d1d5db;
            vertical-align: top;
            line-height: 1.45;
            word-wrap: break-word;
        }
        table.data tbody tr:nth-child(even) td { background: #f0fdfa; }
        table.data tbody tr { page-break-inside: avoid; }
        .center { text-align: center; }
        .muted { color: #6b7280; }
        .empty { padding: 18px; text-align: center; color: #6b7280; border: 1px solid #d1d5db; }

        .footer { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Keluhan</h1>
        <p>Portal Pelaporan SIMRS</p>

        <table class="meta">
            <tr>
                <td><span class="label">Periode:</span> <span class="value">{{ $period }}</span></td>
                <td><span class="label">Unit:</span> <span class="value">{{ $unitLabel ?: 'Semua Unit' }}</span></td>
                <td><span class="label">Kategori:</span> <span class="value">{{ $categoryLabel ?: 'Semua Kategori' }}</span></td>
                <td><span class="label">Total:</span> <span class="value">{{ $total }} pelaporan</span></td>
            </tr>
        </table>
    </div>

    @if(count($rows) > 0)
        <table class="data">
            <colgroup>
                <col style="width: 4%">
                <col style="width: 12%">
                <col style="width: 14%">
                <col style="width: 16%">
                <col style="width: 30%">
                <col style="width: 7%">
                <col style="width: 12%">
                <col style="width: 5%">
            </colgroup>
            <thead>
                <tr>
                    <th class="center">No</th>
                    <th>Waktu</th>
                    <th>Unit</th>
                    <th>Kategori</th>
                    <th>Keluhan</th>
                    <th class="center">Jml</th>
                    <th>Pelapor</th>
                    <th class="center">Lamp.</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td class="center">{{ $row[0] }}</td>
                        <td>{{ $row[1] }}</td>
                        <td>{{ $row[2] }}</td>
                        <td>{{ $row[3] }}</td>
                        <td>{!! nl2br(e($row[4])) !!}</td>
                        <td class="center">{{ $row[5] }}</td>
                        <td>{{ $row[6] }}</td>
                        <td class="center">{{ $row[7] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="empty">Tidak ada pelaporan pada filter yang dipilih.</div>
    @endif

    <div class="footer">Dicetak pada {{ $printedAt }}</div>
</body>
</html>
