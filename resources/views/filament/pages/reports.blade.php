<x-filament-panels::page>
    <style>
        .reports-page{--reports-ink:#172033;--reports-muted:#718096;--reports-line:#e6eaf0;--reports-surface:#fff;--reports-soft:#f7f8fa;color:var(--reports-ink)}
        .reports-page *{box-sizing:border-box}
        .reports-page__stack{display:grid;gap:22px}
        .reports-page__tabs{display:flex;gap:8px;overflow-x:auto;padding:3px 2px 8px;scrollbar-width:thin}
        .reports-page__tab{flex:0 0 auto;border:1px solid var(--reports-line);border-radius:10px;background:#fff;color:#526071;padding:10px 14px;font-family:inherit;font-size:13px;font-weight:600;line-height:1.2;white-space:nowrap;cursor:pointer;transition:background .15s,border-color .15s,color .15s}
        .reports-page__tab:hover{border-color:#f29a68;color:#c84b0b;background:#fffaf7}
        .reports-page__tab[aria-current="page"]{background:#c84b0b;border-color:#c84b0b;color:#fff;box-shadow:0 3px 8px #c84b0b2b}
        .reports-page__panel{background:var(--reports-surface);border:1px solid var(--reports-line);border-radius:14px;box-shadow:0 2px 8px #17203308}
        .reports-page__filters{padding:18px}
        .reports-page__filter-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px;align-items:end}
        .reports-page__field{display:grid;gap:7px;min-width:0}
        .reports-page__label{font-size:12px;font-weight:650;color:#526071}
        .reports-page__control{width:100%;min-height:42px;border:1px solid #d9dfe7;border-radius:9px;background:#fff;padding:9px 11px;color:var(--reports-ink);font-family:inherit;font-size:13px;font-weight:400;line-height:1.3;outline:none;transition:border-color .15s,box-shadow .15s}
        .reports-page__control:focus{border-color:#df6b2e;box-shadow:0 0 0 3px #df6b2e1c}
        .reports-page__actions{display:flex;gap:8px}
        .reports-page__button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;border:1px solid transparent;border-radius:9px;padding:9px 13px;font-family:inherit;font-size:13px;font-weight:650;line-height:1;white-space:nowrap;cursor:pointer;transition:filter .15s,transform .15s}
        .reports-page__button:hover{filter:brightness(.96);transform:translateY(-1px)}
        .reports-page__button--primary{background:#16845b;color:#fff}
        .reports-page__button--neutral{background:#273449;color:#fff}
        .reports-page__summary{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px}
        .reports-page__metric{position:relative;overflow:hidden;padding:17px 16px;border:1px solid var(--reports-line);border-radius:13px;background:#fff;box-shadow:0 2px 8px #17203308}
        .reports-page__metric:before{position:absolute;inset:0 auto 0 0;width:3px;background:#df6b2e;content:""}
        .reports-page__metric-label{margin-bottom:9px;color:var(--reports-muted);font-size:12px;font-weight:600}
        .reports-page__metric-value{font-size:clamp(17px,1.5vw,23px);font-weight:750;letter-spacing:-.035em;line-height:1.2;overflow-wrap:anywhere}
        .reports-page__metric--success:before{background:#16845b}.reports-page__metric--success .reports-page__metric-value{color:#16845b}
        .reports-page__metric--danger:before{background:#d14343}.reports-page__metric--danger .reports-page__metric-value{color:#c03939}
        .reports-page__table-panel{overflow:hidden}
        .reports-page__table-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:17px 19px;border-bottom:1px solid var(--reports-line)}
        .reports-page__table-title{margin:0;font-size:15px;font-weight:700;letter-spacing:-.01em}
        .reports-page__table-count{color:var(--reports-muted);font-size:12px}
        .reports-page__table-wrap{overflow-x:auto}
        .reports-page__table{width:100%;border-collapse:collapse;text-align:left;font-size:13px;white-space:nowrap}
        .reports-page__table thead{background:#f7f8fa;color:#526071}
        .reports-page__table th{padding:12px 16px;border-bottom:1px solid var(--reports-line);font-size:11px;font-weight:700;letter-spacing:.045em;text-transform:uppercase}
        .reports-page__table td{padding:13px 16px;border-bottom:1px solid #edf0f4;color:#344054;vertical-align:middle}
        .reports-page__table tbody tr:last-child td{border-bottom:0}
        .reports-page__table tbody tr:hover{background:#fafbfc}
        .reports-page__table td:first-child{width:52px;color:#8792a2}
        .reports-page__table .reports-page__primary-cell{font-weight:650;color:#172033}
        .reports-page__empty{padding:42px 20px!important;text-align:center;color:var(--reports-muted)!important;white-space:normal}
        .reports-page__status{display:inline-flex;align-items:center;border-radius:999px;padding:5px 9px;background:#f0f2f5;color:#596579;font-size:11px;font-weight:650;text-transform:capitalize}
        .reports-page__status--paid,.reports-page__status--completed,.reports-page__status--processing{background:#e7f6ee;color:#18764e}
        .reports-page__status--cancelled,.reports-page__status--rejected{background:#fff0ef;color:#b53835}
        .reports-page__status--pending,.reports-page__status--unpaid{background:#fff6e5;color:#9b6400}
        @media(max-width:1200px){.reports-page__filter-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.reports-page__summary{grid-template-columns:repeat(3,minmax(0,1fr))}}
        @media(max-width:700px){.reports-page__stack{gap:16px}.reports-page__filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.reports-page__summary{grid-template-columns:repeat(2,minmax(0,1fr))}.reports-page__filters{padding:14px}.reports-page__actions{grid-column:1/-1}.reports-page__button{flex:1}.reports-page__table th,.reports-page__table td{padding:11px 12px}}
        @media(max-width:420px){.reports-page__filter-grid{grid-template-columns:1fr}.reports-page__actions{grid-column:auto}.reports-page__summary{gap:9px}.reports-page__metric{padding:14px 12px}}
        @media print{
            @page{size:landscape;margin:12mm}
            html,body{width:100%!important;background:#fff!important}
            .fi-sidebar,.fi-topbar,.fi-topbar-ctn,.fi-sidebar-close-overlay,.fi-sidebar-open-overlay{display:none!important}
            .fi-layout,.fi-main-ctn,.fi-main,.fi-page,.fi-page-header-main-ctn,.fi-page-main,.fi-page-content{display:block!important;width:100%!important;max-width:none!important;margin:0!important;padding:0!important}
            .reports-page__tabs,.reports-page__filters{display:none!important}
            .reports-page__stack{gap:12px}
            .reports-page__panel,.reports-page__metric{box-shadow:none;break-inside:avoid}
            .reports-page__table-panel{overflow:visible}
            .reports-page__table-wrap{overflow:visible}
            .reports-page__table{font-size:10px;white-space:normal}
            .reports-page__table th,.reports-page__table td{padding:7px}
        }
    </style>

    @php($data = $this->getReportData())

    <div class="reports-page">
        <div class="reports-page__stack">
            <nav class="reports-page__tabs print:hidden" aria-label="Jenis laporan">
                @foreach($this->getReportTabs() as $key => $label)
                    <button
                        type="button"
                        wire:click="setTab('{{ $key }}')"
                        class="reports-page__tab"
                        @if($activeTab === $key) aria-current="page" @endif
                    >{{ \Illuminate\Support\Str::after($label, '. ') }}</button>
                @endforeach
            </nav>

            <section class="reports-page__panel reports-page__filters print:hidden" aria-label="Filter laporan">
                <div class="reports-page__filter-grid">
                    <label class="reports-page__field">
                        <span class="reports-page__label">Dari tanggal</span>
                        <input type="date" wire:model.live="startDate" class="reports-page__control">
                    </label>
                    <label class="reports-page__field">
                        <span class="reports-page__label">Sampai tanggal</span>
                        <input type="date" wire:model.live="endDate" class="reports-page__control">
                    </label>
                    <label class="reports-page__field">
                        <span class="reports-page__label">Bulan</span>
                        <select wire:model.live="month" class="reports-page__control">
                            <option value="">Semua bulan</option>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                            @endfor
                        </select>
                    </label>
                    <label class="reports-page__field">
                        <span class="reports-page__label">Tahun</span>
                        <input type="number" wire:model.live="year" placeholder="2026" class="reports-page__control">
                    </label>
                    <label class="reports-page__field">
                        <span class="reports-page__label">Pencarian</span>
                        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Order, produk, customer..." class="reports-page__control">
                    </label>
                    <div class="reports-page__actions">
                        <button type="button" wire:click="exportCsv" class="reports-page__button reports-page__button--primary">Export Excel</button>
                        <button type="button" onclick="window.print()" class="reports-page__button reports-page__button--neutral">Cetak</button>
                    </div>
                </div>
            </section>

            @if($activeTab === 'penjualan' && isset($data['summary']))
                <section class="reports-page__summary" aria-label="Ringkasan penjualan">
                    <article class="reports-page__metric"><div class="reports-page__metric-label">Total transaksi</div><div class="reports-page__metric-value">{{ number_format($data['summary']['total_transaksi'], 0, ',', '.') }}</div></article>
                    <article class="reports-page__metric"><div class="reports-page__metric-label">Total omzet</div><div class="reports-page__metric-value">Rp {{ number_format($data['summary']['total_omzet'], 0, ',', '.') }}</div></article>
                    <article class="reports-page__metric"><div class="reports-page__metric-label">Motor terjual</div><div class="reports-page__metric-value">{{ number_format($data['summary']['motor_terjual'], 0, ',', '.') }} unit</div></article>
                    <article class="reports-page__metric"><div class="reports-page__metric-label">Sparepart terjual</div><div class="reports-page__metric-value">{{ number_format($data['summary']['sparepart_terjual'], 0, ',', '.') }} item</div></article>
                    <article class="reports-page__metric reports-page__metric--success"><div class="reports-page__metric-label">Berhasil</div><div class="reports-page__metric-value">{{ number_format($data['summary']['transaksi_berhasil'], 0, ',', '.') }}</div></article>
                    <article class="reports-page__metric reports-page__metric--danger"><div class="reports-page__metric-label">Dibatalkan</div><div class="reports-page__metric-value">{{ number_format($data['summary']['transaksi_dibatalkan'], 0, ',', '.') }}</div></article>
                </section>
            @endif

            <section class="reports-page__panel reports-page__table-panel">
                <header class="reports-page__table-heading">
                    <h2 class="reports-page__table-title">{{ \Illuminate\Support\Str::after($this->getReportTabs()[$activeTab] ?? 'Laporan', '. ') }}</h2>
                    <span class="reports-page__table-count">{{ number_format($data['rows']->count(), 0, ',', '.') }} data</span>
                </header>
                <div class="reports-page__table-wrap">
                    <table class="reports-page__table">
                        <thead><tr>
                            <th>No</th>
                            @if($activeTab === 'penjualan')
                                <th>No Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Tanggal</th>
                            @elseif($activeTab === 'terlaris')
                                <th>Nama produk</th><th>Jumlah terjual</th><th>Total nilai</th>
                            @elseif($activeTab === 'motor')
                                <th>Nama motor</th><th>Metode</th><th>Status</th><th>Unit terjual</th><th>Total nilai</th>
                            @elseif($activeTab === 'sparepart')
                                <th>Nama sparepart</th><th>Jumlah terjual</th><th>Total nilai</th>
                            @elseif($activeTab === 'pembayaran')
                                <th>No Order</th><th>Customer</th><th>DP</th><th>Sisa tagihan</th><th>Total</th><th>Metode</th><th>Status bayar</th>
                            @elseif($activeTab === 'kredit')
                                <th>No pengajuan</th><th>No Order</th><th>Customer</th><th>Leasing</th><th>DP awal</th><th>DP leasing</th><th>Kekurangan DP</th><th>Status</th>
                            @elseif($activeTab === 'stok')
                                <th>Nama produk</th><th>Kategori</th><th>Stok</th><th>Status stok</th>
                            @elseif($activeTab === 'customer')
                                <th>Nama customer</th><th>Email</th><th>No telepon</th><th>Total transaksi</th><th>Total pembelian</th>
                            @endif
                        </tr></thead>
                        <tbody>
                            @forelse($data['rows'] as $i => $row)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    @if($activeTab === 'penjualan')
                                        <td class="reports-page__primary-cell">{{ $row->order_no }}</td>
                                        <td>{{ $row->buyer_name ?: ($row->user?->name ?? '-') }}</td>
                                        <td>Rp {{ number_format($row->total, 0, ',', '.') }}</td>
                                        <td><span class="reports-page__status reports-page__status--{{ \Illuminate\Support\Str::slug($row->status) }}">{{ $row->status }}</span></td>
                                        <td>{{ $row->created_at?->format('d/m/Y') }}</td>
                                    @elseif($activeTab === 'terlaris' || $activeTab === 'sparepart')
                                        <td class="reports-page__primary-cell">{{ $row->name }}</td><td>{{ number_format($row->total_qty, 0, ',', '.') }}</td><td>Rp {{ number_format($row->total_value, 0, ',', '.') }}</td>
                                    @elseif($activeTab === 'motor')
                                        <td class="reports-page__primary-cell">{{ $row->name }}</td><td>{{ strtoupper($row->purchase_type) }}</td><td><span class="reports-page__status reports-page__status--{{ \Illuminate\Support\Str::slug($row->status) }}">{{ $row->status }}</span></td><td>{{ number_format($row->total_qty, 0, ',', '.') }}</td><td>Rp {{ number_format($row->total_value, 0, ',', '.') }}</td>
                                    @elseif($activeTab === 'pembayaran')
                                        <td class="reports-page__primary-cell">{{ $row->order_no }}</td><td>{{ $row->buyer_name ?: ($row->user?->name ?? '-') }}</td><td>Rp {{ number_format($row->dp_amount, 0, ',', '.') }}</td><td>Rp {{ number_format($row->remaining_amount, 0, ',', '.') }}</td><td>Rp {{ number_format($row->total, 0, ',', '.') }}</td><td>{{ strtoupper($row->payment_method ?? '-') }}</td><td><span class="reports-page__status reports-page__status--{{ \Illuminate\Support\Str::slug($row->payment_status) }}">{{ $row->payment_status }}</span></td>
                                    @elseif($activeTab === 'kredit')
                                        <td class="reports-page__primary-cell">{{ $row->application_no }}</td><td>{{ $row->order?->order_no ?? '-' }}</td><td>{{ $row->order?->buyer_name ?? $row->order?->user?->name ?? '-' }}</td><td>{{ $row->leasing_name ?: '-' }}</td><td>Rp {{ number_format($row->initial_dp_amount ?? 0, 0, ',', '.') }}</td><td>Rp {{ number_format($row->leasing_dp_amount ?? 0, 0, ',', '.') }}</td><td>Rp {{ number_format($row->dp_shortfall_amount ?? 0, 0, ',', '.') }}</td><td><span class="reports-page__status reports-page__status--{{ \Illuminate\Support\Str::slug($row->status) }}">{{ $row->status }}</span></td>
                                    @elseif($activeTab === 'stok')
                                        <td class="reports-page__primary-cell">{{ $row->name }}</td><td>{{ $row->category?->name ?? '-' }}</td><td>{{ number_format($row->stock, 0, ',', '.') }}</td><td><span class="reports-page__status">{{ $row->stock_status }}</span></td>
                                    @elseif($activeTab === 'customer')
                                        <td class="reports-page__primary-cell">{{ $row->name }}</td><td>{{ $row->email }}</td><td>{{ $row->phone ?? '-' }}</td><td>{{ number_format($row->orders_count, 0, ',', '.') }}</td><td>Rp {{ number_format($row->orders_sum_total ?? 0, 0, ',', '.') }}</td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="9" class="reports-page__empty">Belum ada data untuk filter ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page>
