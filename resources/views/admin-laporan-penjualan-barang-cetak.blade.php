<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penjualan per Barang - Accurate</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm;
        }
        body {
            font-family: 'Courier New', Courier, monospace, Arial, sans-serif;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 20px;
            font-size: 13px;
        }
        .header {
            text-align: center;
            margin-bottom: 25px;
        }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
            letter-spacing: 0.5px;
        }
        .report-title {
            font-size: 22px;
            font-weight: bold;
            color: #8B0000;
            margin: 4px 0;
            font-family: Arial, Helvetica, sans-serif;
        }
        .period {
            font-size: 13px;
            margin-bottom: 15px;
        }
        .branch {
            text-align: right;
            font-size: 11px;
            font-style: italic;
            margin-bottom: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1.5px solid #000;
            padding: 6px 10px;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
        }
        th.text-left { text-align: left; }
        th.text-right { text-align: right; }
        td.text-center { text-align: center; }
        td.text-right { text-align: right; }
        .total-row {
            font-weight: bold;
            background-color: #fafafa;
        }
        .no-print {
            background: #2e1065;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: Arial, sans-serif;
        }
        .btn {
            background: #10b981;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            font-size: 13px;
        }
        .btn-close {
            background: #ef4444;
            margin-left: 8px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <div>
            <strong>Mode Cetak Laporan (Penjualan per Barang)</strong>
            <div style="font-size:11px;opacity:0.8;">Format lembar kerja resmi Bubee Indonesia</div>
        </div>
        <div>
            <button class="btn" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
            <button class="btn btn-close" onclick="window.close()">✖ Tutup</button>
        </div>
    </div>

    <div class="header">
        <div style="display:flex; align-items:center; justify-content:center; gap:10px; margin-bottom:6px;">
            <img src="/images/logo-bubee.png" style="height:36px; width:auto; object-fit:contain;" alt="Bubee">
            <span class="company-name" style="margin:0; font-size:18px;">BUBEE INDONESIA</span>
        </div>
        <div class="report-title">Penjualan per Barang</div>
        <div class="period">Dari {{ \Carbon\Carbon::parse($dari)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($sampai)->format('d M Y') }}</div>
    </div>

    <div class="branch">Cabang : [Semua Cabang]</div>

    <table>
        <thead>
            <tr>
                <th class="text-left" style="width: 50%;">Nama Barang</th>
                <th class="text-center" style="width: 12%;">Satuan</th>
                <th class="text-center" style="width: 15%;">Kuantitas</th>
                <th class="text-right" style="width: 23%;">Penjualan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($penjualanPerBarang as $b)
            <tr>
                <td>{{ $b->nama_barang }}</td>
                <td class="text-center">{{ $b->satuan }}</td>
                <td class="text-center">{{ number_format($b->kuantitas, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($b->penjualan, 2, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center" style="padding: 20px; color: #666;">Tidak ada transaksi penjualan barang pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
        @if($penjualanPerBarang->isNotEmpty())
        <tfoot>
            <tr class="total-row">
                <td style="text-align: right; font-weight: bold;">TOTAL :</td>
                <td class="text-center">PCS</td>
                <td class="text-center font-bold">{{ number_format($penjualanPerBarang->sum('kuantitas'), 0, ',', '.') }}</td>
                <td class="text-right font-bold">{{ number_format($penjualanPerBarang->sum('penjualan'), 2, ',', '.') }}</td>
            </tr>
        </tfoot>
        @endif
    </table>

</body>
</html>