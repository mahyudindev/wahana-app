<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $settings->playground_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; line-height: 1.4; }
        .header { width: 100%; border-bottom: 2px solid #0b1030; padding-bottom: 10px; margin-bottom: 14px; }
        .header td { vertical-align: middle; }
        .logo { width: 54px; height: 54px; border-radius: 6px; }
        .title { font-size: 15px; font-weight: bold; color: #0b1030; margin: 0; }
        .subtitle { font-size: 9px; color: #475569; margin: 2px 0 0; }
        h2 { font-size: 11px; color: #0b1030; margin: 14px 0 6px; border-left: 3px solid #d92027; padding-left: 6px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th { background: #0b1030; color: #ffffff; text-align: left; padding: 5px 6px; font-size: 9px; }
        table.data td { border-bottom: 1px solid #e2e8f0; padding: 4px 6px; font-size: 9px; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .note { background: #f8fafc; border: 1px solid #cbd5e1; padding: 7px 9px; font-size: 8.5px; color: #334155; margin-bottom: 10px; }
    </style>
</head>
<body>
    @php
        $idr = fn (int $n) => 'Rp ' . number_format($n, 0, ',', '.');
    @endphp

    <table class="header">
        <tr>
            @if ($logoDataUri)
                <td style="width: 64px;"><img src="{{ $logoDataUri }}" class="logo" alt="Logo"></td>
            @endif
            <td>
                <p class="title">{{ $settings->playground_name }} - Laporan Keuangan &amp; Operasional</p>
                <p class="subtitle">Periode (WIB): {{ $period['from_wib'] }} s/d {{ $period['to_wib'] }} | Dicetak: {{ $generatedAtWib }} oleh {{ $generatedBy }}</p>
            </td>
        </tr>
    </table>

    <div class="note">
        <strong>Catatan Akuntansi:</strong> Top-Up Wallet merupakan kewajiban (<em>wallet liability</em>) hingga digunakan di wahana.
        Pendapatan Bermain (<em>Play Revenue</em>) diakui saat transaksi bermain diposting, dan Biaya Kartu dicatat terpisah sebagai pendapatan non-wallet.
    </div>

    <h2>Ringkasan KPI Periode</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Metrik Utama</th>
                <th class="num">Nilai</th>
                <th>Metrik Operasional &amp; Kewajiban</th>
                <th class="num">Nilai</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Pendapatan Bermain Kotor</td>
                <td class="num">{{ $idr($overview['gross_play_revenue']) }}</td>
                <td>Volume Top-Up Wallet (Liability)</td>
                <td class="num">{{ $idr($overview['topup_volume']) }}</td>
            </tr>
            <tr>
                <td>Total Refund / Reversal</td>
                <td class="num">{{ $idr($overview['refund_total']) }}</td>
                <td>Saldo Wallet Member Mengendap</td>
                <td class="num">{{ $idr($overview['outstanding_wallet_liability']) }}</td>
            </tr>
            <tr>
                <td><strong>Pendapatan Bermain Bersih</strong></td>
                <td class="num"><strong>{{ $idr($overview['net_play_revenue']) }}</strong></td>
                <td>Kas Tunai Masuk (Top-Up + Kartu)</td>
                <td class="num">{{ $idr($overview['cash_collected']) }}</td>
            </tr>
            <tr>
                <td>Pendapatan Biaya Kartu</td>
                <td class="num">{{ $idr($overview['card_fee_revenue']) }}</td>
                <td>Transaksi Bermain / Top-Up</td>
                <td class="num">{{ $overview['play_count'] }} / {{ $overview['topup_count'] }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Pendapatan per Wahana</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Wahana</th>
                <th class="num">Transaksi</th>
                <th class="num">Pengunjung</th>
                <th class="num">Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($wahana as $w)
                <tr>
                    <td>{{ $w['wahana_code'] }}</td>
                    <td>{{ $w['wahana_name'] }}</td>
                    <td class="num">{{ $w['tx_count'] }}</td>
                    <td class="num">{{ $w['guest_count'] }}</td>
                    <td class="num">{{ $idr($w['gross_revenue']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada transaksi bermain pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Shift Kasir &amp; Rekonsiliasi Kas</h2>
    <table class="data">
        <thead>
            <tr>
                <th>No. Shift</th>
                <th>Kasir</th>
                <th>Status</th>
                <th class="num">Modal Awal</th>
                <th class="num">Kas Seharusnya</th>
                <th class="num">Kas Fisik</th>
                <th class="num">Selisih</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($shifts as $s)
                <tr>
                    <td>{{ $s['shift_number'] }}</td>
                    <td>{{ $s['cashier_name'] }}</td>
                    <td>{{ strtoupper($s['status']) }}</td>
                    <td class="num">{{ $idr($s['opening_cash']) }}</td>
                    <td class="num">{{ $s['expected_cash'] !== null ? $idr($s['expected_cash']) : '-' }}</td>
                    <td class="num">{{ $s['actual_cash'] !== null ? $idr($s['actual_cash']) : '-' }}</td>
                    <td class="num">{{ $s['cash_variance'] !== null ? $idr($s['cash_variance']) : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada shift pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Transaksi Terbaru (Maks. 150 Baris)</h2>
    <table class="data">
        <thead>
            <tr>
                <th>No. Transaksi</th>
                <th>Waktu (WIB)</th>
                <th>Tipe</th>
                <th>Member</th>
                <th>Staf</th>
                <th class="num">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $t)
                <tr>
                    <td>{{ $t['transaction_number'] }}</td>
                    <td>{{ $t['transacted_at_wib'] }}</td>
                    <td>{{ $t['type'] }}</td>
                    <td>{{ $t['member_name'] }}</td>
                    <td>{{ $t['staff_name'] }}</td>
                    <td class="num">{{ $idr($t['total_amount']) }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada transaksi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
