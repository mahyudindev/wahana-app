<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $settings->playground_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #0f172a; line-height: 1.4; }
        .header { width: 100%; border-bottom: 2px solid #12417c; padding-bottom: 10px; margin-bottom: 12px; }
        .header td { vertical-align: middle; }
        .logo { width: 50px; height: 50px; border-radius: 6px; }
        .title { font-size: 14px; font-weight: bold; color: #12417c; margin: 0; }
        .subtitle { font-size: 8.5px; color: #475569; margin: 2px 0 0; }
        h2 { font-size: 10.5px; color: #12417c; margin: 12px 0 5px; border-left: 3px solid #1d69d4; padding-left: 6px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th { background: #12417c; color: #ffffff; text-align: left; padding: 4px 6px; font-size: 8.5px; }
        table.data td { border-bottom: 1px solid #e2e8f0; padding: 3.5px 6px; font-size: 8.5px; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .note { background: #f8fafc; border: 1px solid #cbd5e1; padding: 6px 8px; font-size: 8px; color: #334155; margin-bottom: 10px; }
    </style>
</head>
<body>
    @php
        $idr = fn (int $n) => 'Rp ' . number_format($n, 0, ',', '.');
    @endphp

    <table class="header">
        <tr>
            @if ($logoDataUri)
                <td style="width: 58px;"><img src="{{ $logoDataUri }}" class="logo" alt="Logo"></td>
            @endif
            <td>
                <p class="title">{{ $settings->playground_name }} - Laporan Keuangan</p>
                <p class="subtitle">Periode (WIB): {{ $period['from_wib'] }} s/d {{ $period['to_wib'] }} | Dicetak: {{ $generatedAtWib }} oleh {{ $generatedBy }}</p>
            </td>
        </tr>
    </table>

    <div class="note">
        <strong>Catatan:</strong> Top-Up Wallet dicatat sebagai kewajiban (<em>wallet liability</em>) hingga dipakai membeli tiket masuk.
        Pendapatan tiket diakui saat tap masuk, dan laba bersih operasional dihitung dari (Pendapatan Tiket Bersih + Biaya Kartu) &minus; Pengeluaran.
    </div>

    <h2>1. Ringkasan Laporan</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Metrik Pendapatan &amp; Beban</th>
                <th class="num">Nilai</th>
                <th>Metrik Wallet &amp; Pengunjung</th>
                <th class="num">Nilai</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Pendapatan Tiket Bersih</td>
                <td class="num">{{ $idr($overview['net_ticket_revenue']) }}</td>
                <td>Volume Top-Up (Liability)</td>
                <td class="num">{{ $idr($overview['topup_volume']) }}</td>
            </tr>
            <tr>
                <td>Pendapatan Biaya Kartu</td>
                <td class="num">{{ $idr($overview['card_fee_revenue']) }}</td>
                <td>Saldo Wallet Mengendap</td>
                <td class="num">{{ $idr($overview['outstanding_wallet_liability']) }}</td>
            </tr>
            <tr>
                <td>Total Pengeluaran</td>
                <td class="num">{{ $idr($overview['total_expenses']) }}</td>
                <td>Total Pengunjung Masuk</td>
                <td class="num">{{ $overview['guest_count'] }} orang</td>
            </tr>
            <tr>
                <td><strong>Laba Bersih Operasional</strong></td>
                <td class="num"><strong>{{ $idr($overview['operating_net_income']) }}</strong></td>
                <td>Refund / Reversal</td>
                <td class="num">{{ $idr($overview['refund_total']) }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Paket &amp; Tiket Terjual</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Paket / Tiket</th>
                <th class="num">Unit</th>
                <th class="num">Pengunjung</th>
                <th class="num">Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tickets as $t)
                <tr>
                    <td>{{ $t['ticket_code'] }}</td>
                    <td>{{ $t['ticket_name'] }}</td>
                    <td class="num">{{ $t['qty_sold'] }}</td>
                    <td class="num">{{ $t['guest_count'] }}</td>
                    <td class="num">{{ $idr($t['gross_revenue']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada transaksi tiket masuk pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>2. Laporan Transaksi (Maks. 150 Baris)</h2>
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

    <h2>3. Laporan Pengeluaran (Maks. 150 Baris)</h2>
    <table class="data">
        <thead>
            <tr>
                <th>No. Pengeluaran</th>
                <th>Waktu (WIB)</th>
                <th>Kategori</th>
                <th>Judul</th>
                <th>Metode</th>
                <th class="num">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($expenses as $e)
                <tr>
                    <td>{{ $e['expense_number'] }}</td>
                    <td>{{ $e['spent_at_wib'] }}</td>
                    <td>{{ $e['category_label'] }}</td>
                    <td>{{ $e['title'] }}</td>
                    <td>{{ $e['payment_method'] }}</td>
                    <td class="num">{{ $idr($e['amount']) }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada pengeluaran pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
