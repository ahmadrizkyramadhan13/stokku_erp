<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rincian Nota Kulakan {{ $nota['kode_nota'] ?? '' }} - Warung Sembako &amp; Sayur Adhi Jaya</title>
    <style>
        @page {
            margin: 22px 24px;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #0F172A;
            line-height: 1.4;
            margin: 0;
            padding: 0;
            font-size: 10.5px;
        }
        .header-bar {
            border-bottom: 3px solid #0D9488;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .brand-badge {
            display: inline-block;
            background-color: #CCFBF1;
            color: #0F766E;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 2px 7px;
            border-radius: 4px;
            letter-spacing: 0.4px;
            margin-bottom: 4px;
        }
        .doc-title {
            margin: 0;
            color: #0F172A;
            font-size: 15.5px;
            font-weight: bold;
        }
        .doc-subtitle {
            margin: 3px 0 0;
            color: #475569;
            font-size: 10px;
        }
        .nota-code-box {
            text-align: right;
        }
        .nota-code {
            font-size: 14px;
            font-weight: bold;
            color: #0F766E;
            margin: 0;
        }
        .printed-at {
            font-size: 9px;
            color: #64748B;
            margin-top: 3px;
        }

        /* Metadata Box */
        .meta-box {
            background-color: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            padding: 8px 10px;
            margin-bottom: 12px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 2px 4px;
            font-size: 10px;
            vertical-align: top;
        }
        .meta-label {
            color: #64748B;
            width: 18%;
        }
        .meta-val {
            color: #0F172A;
            font-weight: bold;
            width: 32%;
        }

        /* 4 Kartu Ringkasan Proyeksi Keuangan */
        .cards-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 10px -6px;
        }
        .card-cell {
            width: 25%;
            background-color: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            padding: 8px 9px;
            vertical-align: top;
        }
        .card-cell-net-pos {
            background-color: #ECFDF5;
            border: 1px solid #6EE7B7;
        }
        .card-cell-net-neg {
            background-color: #FEF2F2;
            border: 1px solid #FCA5A5;
        }
        .card-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748B;
            margin-bottom: 3px;
        }
        .card-value {
            font-size: 13px;
            font-weight: bold;
            color: #0F172A;
        }
        .card-sub {
            font-size: 9px;
            color: #64748B;
            margin-top: 2px;
        }
        .text-teal { color: #0F766E; }
        .text-green { color: #059669; }
        .text-red { color: #DC2626; }
        .text-amber { color: #B45309; }

        /* Pengurang Laba Bersih */
        .deduction-box {
            background-color: #F0FDFA;
            border: 1px solid #99F6E4;
            border-radius: 6px;
            padding: 7px 10px;
            margin-bottom: 14px;
        }
        .deduction-table {
            width: 100%;
            border-collapse: collapse;
        }
        .deduction-table td {
            font-size: 10px;
            padding: 2px 4px;
        }

        /* Section Heading */
        .section-heading {
            font-size: 11.5px;
            font-weight: bold;
            color: #0F172A;
            margin: 0 0 6px 0;
            padding-left: 7px;
            border-left: 3px solid #0D9488;
            text-transform: uppercase;
        }

        /* Tabel Daftar Komoditas */
        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.items-table th,
        table.items-table td {
            border: 1px solid #CBD5E1;
            padding: 5.5px 6px;
            font-size: 9.5px;
            vertical-align: top;
        }
        table.items-table th {
            background-color: #0F766E;
            color: #FFFFFF;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.8px;
            letter-spacing: 0.2px;
        }
        table.items-table tr:nth-child(even) td {
            background-color: #F8FAFC;
        }
        table.items-table tfoot td {
            background-color: #CCFBF1;
            font-weight: bold;
            font-size: 10px;
            border-top: 2px solid #0F766E;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .item-cat {
            color: #64748B;
            font-size: 8.5px;
        }
        .badge-saran {
            display: inline-block;
            background-color: #FEF3C7;
            color: #92400E;
            border: 1px solid #FCD34D;
            padding: 0 4px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
        }
        .footer {
            margin-top: 14px;
            border-top: 1px solid #CBD5E1;
            padding-top: 7px;
            font-size: 8.8px;
            color: #64748B;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $fmtRp = function ($val) {
            $num = round((float) $val);
            if ($num < 0) {
                return '-Rp ' . number_format(abs($num), 0, ',', '.');
            }
            return 'Rp ' . number_format($num, 0, ',', '.');
        };
        $fmtMargin = function ($pct) {
            $num = (float) $pct;
            $sign = $num > 0 ? '+' : '';
            return $sign . number_format($num, 1, ',', '.') . '%';
        };
        $labaKotor = (float) ($summary['estimasi_laba_kotor'] ?? 0);
        $labaBersih = (float) ($summary['estimasi_laba_bersih'] ?? 0);
        $opsCost = (float) ($summary['operational_cost'] ?? 0);
        $shrinkPct = (float) ($summary['shrinkage_percent'] ?? 0);
        $nominalSusut = (float) ($summary['nominal_susut'] ?? 0);
        $totalPengurang = $opsCost + $nominalSusut;
        $shrinkPctLabel = rtrim(rtrim(number_format($shrinkPct, 2, ',', '.'), '0'), ',');
    @endphp

    <!-- HEADER DOKUMEN -->
    <div class="header-bar">
        <table class="header-table">
            <tr>
                <td width="72%">
                    <span class="brand-badge">STOKKU ERP &bull; Laporan Kulakan Pasar</span>
                    <h1 class="doc-title">Warung Sembako &amp; Sayur Adhi Jaya &mdash; Rincian Nota Kulakan</h1>
                    <p class="doc-subtitle">Rekapitulasi belanja stok masuk beserta proyeksi omzet, laba kotor, dan estimasi laba bersih warung</p>
                </td>
                <td width="28%" class="nota-code-box">
                    <p class="nota-code">{{ $nota['kode_nota'] ?? '-' }}</p>
                    <div class="printed-at">Dicetak: {{ $printedAt ?? now()->translatedFormat('d F Y H:i') . ' WIB' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- METADATA NOTA KULAKAN -->
    <div class="meta-box">
        <table class="meta-table">
            <tr>
                <td class="meta-label">Tanggal Kulakan</td>
                <td class="meta-val">
                    {{ $nota['purchase_date'] ?? '-' }}
                    @if(!empty($nota['purchase_time']))
                        ({{ $nota['purchase_time'] }})
                    @endif
                </td>
                <td class="meta-label">Pedagang / Pasar</td>
                <td class="meta-val">{{ $nota['supplier_name'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Total Komoditas</td>
                <td class="meta-val">{{ $nota['total_komoditas'] ?? count($items) }} Jenis Barang</td>
                <td class="meta-label">Pembayaran &amp; Pencatat</td>
                <td class="meta-val">{{ $nota['payment_method'] ?? 'Tunai' }} &bull; {{ $nota['recorded_by'] ?? 'Tim Warung' }}</td>
            </tr>
            @if(!empty($nota['notes']))
                <tr>
                    <td class="meta-label">Catatan Nota</td>
                    <td colspan="3" style="color: #334155;">{{ $nota['notes'] }}</td>
                </tr>
            @endif
        </table>
    </div>

    <!-- 4 KARTU RINGKASAN PROYEKSI KEUANGAN -->
    <table class="cards-table">
        <tr>
            <td class="card-cell">
                <div class="card-label">Total Modal (HPP)</div>
                <div class="card-value">{{ $fmtRp($summary['total_modal'] ?? 0) }}</div>
                <div class="card-sub">Uang keluar aktual</div>
            </td>
            <td class="card-cell">
                <div class="card-label">Estimasi Omzet</div>
                <div class="card-value text-teal">{{ $fmtRp($summary['estimasi_omzet'] ?? 0) }}</div>
                <div class="card-sub">Jika seluruh stok terjual</div>
            </td>
            <td class="card-cell">
                <div class="card-label">Estimasi Laba Kotor</div>
                <div class="card-value {{ $labaKotor < 0 ? 'text-red' : 'text-green' }}">
                    {{ $fmtRp($labaKotor) }}
                </div>
                <div class="card-sub {{ $labaKotor < 0 ? 'text-red' : 'text-green' }}">
                    <strong>{{ $fmtMargin($summary['margin_kotor_persen'] ?? 0) }} margin</strong>
                </div>
            </td>
            <td class="card-cell {{ $labaBersih < 0 ? 'card-cell-net-neg' : 'card-cell-net-pos' }}">
                <div class="card-label {{ $labaBersih < 0 ? 'text-red' : 'text-teal' }}">Estimasi Laba Bersih</div>
                <div class="card-value {{ $labaBersih < 0 ? 'text-red' : 'text-teal' }}">
                    {{ $fmtRp($labaBersih) }}
                </div>
                <div class="card-sub {{ $labaBersih < 0 ? 'text-red' : 'text-teal' }}">
                    <strong>{{ $fmtMargin($summary['margin_bersih_persen'] ?? 0) }} margin bersih</strong>
                </div>
            </td>
        </tr>
    </table>

    <!-- RINCIAN PENGURANG LABA BERSIH -->
    <div class="deduction-box">
        <table class="deduction-table">
            <tr>
                <td width="34%">
                    <strong style="color: #0F766E;">Biaya Pasar (Bensin/Parkir/Plastik):</strong><br>
                    <span>{{ $fmtRp($opsCost) }}</span>
                </td>
                <td width="34%">
                    <strong style="color: #0F766E;">Estimasi Susut Sayur ({{ $shrinkPctLabel }}%):</strong><br>
                    <span>{{ $fmtRp($nominalSusut) }}</span>
                </td>
                <td width="32%" class="text-right">
                    <strong style="color: #0F172A;">Total Pengurang Laba Bersih:</strong><br>
                    <strong class="{{ $totalPengurang > 0 ? 'text-amber' : '' }}">-{{ $fmtRp($totalPengurang) }}</strong>
                </td>
            </tr>
        </table>
    </div>

    <!-- TABEL LENGKAP SEMUA KOMODITAS -->
    <h2 class="section-heading">Daftar Lengkap Barang Masuk ({{ count($items) }} Komoditas)</h2>
    <table class="items-table">
        <thead>
            <tr>
                <th width="4%" class="text-center">No</th>
                <th width="25%">Nama Komoditas</th>
                <th width="11%" class="text-center">Qty Masuk</th>
                <th width="12%" class="text-right">Harga Beli</th>
                <th width="12%" class="text-right">Subtotal Modal</th>
                <th width="12%" class="text-right">Harga Jual Rak</th>
                <th width="12%" class="text-right">Est. Omzet</th>
                <th width="12%" class="text-right">Est. Laba Kotor</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
                @php
                    $itemLaba = (float) ($item['estimasi_laba_kotor_item'] ?? 0);
                @endphp
                <tr>
                    <td class="text-center">{{ $item['no'] }}</td>
                    <td>
                        <strong>{{ $item['nama_barang'] }}</strong>
                        @if(!empty($item['pakai_harga_saran']))
                            <span class="badge-saran">Saran +25%</span>
                        @endif
                        <br>
                        <span class="item-cat">{{ $item['kategori'] }}</span>
                    </td>
                    <td class="text-center">
                        <strong>+{{ $item['qty_formatted'] }} {{ $item['satuan'] }}</strong>
                    </td>
                    <td class="text-right">
                        {{ $fmtRp($item['harga_beli_satuan']) }}<span class="item-cat">/{{ $item['satuan'] }}</span>
                    </td>
                    <td class="text-right">
                        <strong>{{ $fmtRp($item['subtotal_modal']) }}</strong>
                    </td>
                    <td class="text-right">
                        <span class="text-teal"><strong>{{ $fmtRp($item['harga_jual_satuan']) }}</strong></span><span class="item-cat">/{{ $item['satuan'] }}</span>
                        @if(!empty($item['satuan_eceran_rak']) && $item['satuan_eceran_rak'] !== $item['satuan'])
                            <br><span class="item-cat">({{ $fmtRp($item['harga_jual_eceran_rak']) }}/{{ $item['satuan_eceran_rak'] }})</span>
                        @endif
                    </td>
                    <td class="text-right text-teal">
                        <strong>{{ $fmtRp($item['estimasi_omzet_item']) }}</strong>
                    </td>
                    <td class="text-right {{ $itemLaba < 0 ? 'text-red' : 'text-green' }}">
                        <strong>{{ $fmtRp($itemLaba) }}</strong><br>
                        <span style="font-size: 8.5px;">({{ $fmtMargin($item['margin_persen_item'] ?? 0) }})</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-right">Total Keseluruhan ({{ count($items) }} Komoditas)</td>
                <td class="text-right">{{ $fmtRp($summary['total_modal'] ?? 0) }}</td>
                <td></td>
                <td class="text-right text-teal">{{ $fmtRp($summary['estimasi_omzet'] ?? 0) }}</td>
                <td class="text-right {{ $labaKotor < 0 ? 'text-red' : 'text-green' }}">{{ $fmtRp($labaKotor) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        Dokumen ini dicetak otomatis melalui STOKKU ERP &mdash; Warung Sembako &amp; Sayur Adhi Jaya. Proyeksi omzet dan laba dihitung dari harga jual eceran rak komoditas terkini.
    </div>
</body>
</html>
