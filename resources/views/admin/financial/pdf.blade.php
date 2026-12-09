<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 16px;
        }
        .header {
            border-bottom: 2px solid #0B3D62;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header table {
            width: 100%;
            border-collapse: collapse;
        }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #0B3D62;
            margin-bottom: 2px;
        }
        .company-meta {
            font-size: 10px;
            color: #64748b;
        }
        .report-title {
            font-size: 14px;
            font-weight: bold;
            color: #1687D9;
            text-align: right;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .summary-table td {
            width: 33.33%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
        }
        .summary-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .summary-value {
            font-size: 14px;
            font-weight: bold;
            margin-top: 4px;
        }
        .text-income { color: #15803d; }
        .text-expense { color: #b91c1c; }
        .text-profit { color: #0B3D62; }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th, .data-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            vertical-align: top;
        }
        .data-table th {
            background-color: #0B3D62;
            color: #ffffff;
            font-size: 10px;
            text-align: left;
        }
        .data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .total-row td {
            background-color: #eaf7ff !important;
            font-weight: bold;
        }
        .footer-note {
            margin-top: 14px;
            font-size: 9px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <div class="company-name">{{ $tariff->company_name ?? 'Tirta Mandiri Water Logistics' }}</div>
                    <div class="company-meta">
                        {{ $tariff->company_address ?? '-' }}<br>
                        Telp: {{ $tariff->company_phone ?? '-' }} | Email: {{ $tariff->company_email ?? '-' }}
                    </div>
                </td>
                <td class="text-right">
                    <div class="report-title">LAPORAN LABA-RUGI KEUANGAN</div>
                    <div class="company-meta">{{ $reportTitle }}</div>
                    <div class="company-meta">Dicetak: {{ now()->format('d/m/Y H:i') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="summary-table">
        <tr>
            <td>
                <div class="summary-label">Total Pemasukan (Kas Masuk)</div>
                <div class="summary-value text-income">+ Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-label">Total Pengeluaran (Kas Keluar)</div>
                <div class="summary-value text-expense">- Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-label">Laba Bersih (Pemasukan - Pengeluaran)</div>
                <div class="summary-value {{ $netProfit >= 0 ? 'text-profit' : 'text-expense' }}">
                    Rp {{ number_format($netProfit, 0, ',', '.') }}
                </div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 8%;">Tanggal</th>
                <th style="width: 10%;">Tipe</th>
                <th style="width: 14%;">Kategori</th>
                <th style="width: 30%;">Keterangan</th>
                <th style="width: 14%;">Ref Order</th>
                <th class="text-right" style="width: 12%;">Pemasukan (Rp)</th>
                <th class="text-right" style="width: 12%;">Pengeluaran (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $tx)
                <tr>
                    <td>{{ $tx->transaction_date->format('d/m/Y') }}</td>
                    <td>{{ $tx->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</td>
                    <td>{{ $tx->category }}</td>
                    <td>{{ $tx->description }}</td>
                    <td>{{ $tx->order ? $tx->order->order_number : '-' }}</td>
                    <td class="text-right text-income">
                        {{ $tx->type === 'income' ? number_format($tx->amount, 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right text-expense">
                        {{ $tx->type === 'expense' ? number_format($tx->amount, 0, ',', '.') : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Tidak ada data transaksi pada periode ini.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="5" class="text-right">TOTAL</td>
                <td class="text-right text-income">Rp {{ number_format($totalIncome, 0, ',', '.') }}</td>
                <td class="text-right text-expense">Rp {{ number_format($totalExpense, 0, ',', '.') }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="5" class="text-right">LABA BERSIH (PEMASUKAN - PENGELUARAN)</td>
                <td colspan="2" class="text-right {{ $netProfit >= 0 ? 'text-profit' : 'text-expense' }}">
                    Rp {{ number_format($netProfit, 0, ',', '.') }}
                </td>
            </tr>
        </tbody>
    </table>

    <div class="footer-note">
        Dokumen ini digenerate otomatis oleh Sistem Manajemen Logistik Truk Tangki Air.
    </div>
</body>
</html>
