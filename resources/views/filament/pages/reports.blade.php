<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Tab Navigation --}}
        <div class="flex flex-wrap gap-2 print:hidden">
            @foreach($this->getReportTabs() as $key => $label)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    class="px-3 py-2 text-sm font-medium rounded-lg border transition {{ $activeTab === $key ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Filters & Actions --}}
        <div class="p-4 bg-white rounded-xl border border-gray-200 shadow-sm print:hidden">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Dari Tanggal</label>
                    <input type="date" wire:model.live="startDate" class="w-full rounded-lg border-gray-300 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Sampai Tanggal</label>
                    <input type="date" wire:model.live="endDate" class="w-full rounded-lg border-gray-300 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Bulan</label>
                    <select wire:model.live="month" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="">Semua Bulan</option>
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Tahun</label>
                    <input type="number" wire:model.live="year" placeholder="2026" class="w-full rounded-lg border-gray-300 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Pencarian</label>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Order / Produk / Customer..." class="w-full rounded-lg border-gray-300 text-sm" />
                </div>
                <div class="flex items-end gap-2">
                    <button type="button" wire:click="exportCsv" class="px-3 py-2 bg-success-600 text-white text-sm font-medium rounded-lg hover:bg-success-700">
                        Export Excel
                    </button>
                    <button type="button" onclick="window.print()" class="px-3 py-2 bg-gray-700 text-white text-sm font-medium rounded-lg hover:bg-gray-800">
                        Cetak
                    </button>
                </div>
            </div>
        </div>

        @php($data = $this->getReportData())

        {{-- Summary Cards for Penjualan --}}
        @if($activeTab === 'penjualan' && isset($data['summary']))
            <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
                <div class="p-3 bg-white rounded-xl border border-gray-200">
                    <div class="text-xs text-gray-500">Total Transaksi</div>
                    <div class="text-lg font-bold">{{ $data['summary']['total_transaksi'] }}</div>
                </div>
                <div class="p-3 bg-white rounded-xl border border-gray-200">
                    <div class="text-xs text-gray-500">Total Omzet</div>
                    <div class="text-lg font-bold">Rp {{ number_format($data['summary']['total_omzet'], 0, ',', '.') }}</div>
                </div>
                <div class="p-3 bg-white rounded-xl border border-gray-200">
                    <div class="text-xs text-gray-500">Motor Terjual</div>
                    <div class="text-lg font-bold">{{ $data['summary']['motor_terjual'] }}</div>
                </div>
                <div class="p-3 bg-white rounded-xl border border-gray-200">
                    <div class="text-xs text-gray-500">Sparepart Terjual</div>
                    <div class="text-lg font-bold">{{ $data['summary']['sparepart_terjual'] }}</div>
                </div>
                <div class="p-3 bg-white rounded-xl border border-gray-200">
                    <div class="text-xs text-gray-500">Berhasil</div>
                    <div class="text-lg font-bold text-success-600">{{ $data['summary']['transaksi_berhasil'] }}</div>
                </div>
                <div class="p-3 bg-white rounded-xl border border-gray-200">
                    <div class="text-xs text-gray-500">Dibatalkan</div>
                    <div class="text-lg font-bold text-danger-600">{{ $data['summary']['transaksi_dibatalkan'] }}</div>
                </div>
            </div>
        @endif

        {{-- Data Table --}}
        <div class="bg-white rounded-xl border border-gray-200 overflow-x-auto shadow-sm">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-700 border-b">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        @if($activeTab === 'penjualan')
                            <th class="px-4 py-3">No Order</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Total</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Tanggal</th>
                        @elseif($activeTab === 'terlaris')
                            <th class="px-4 py-3">Nama Produk</th>
                            <th class="px-4 py-3">Jumlah Terjual</th>
                            <th class="px-4 py-3">Total Nilai</th>
                        @elseif($activeTab === 'motor')
                            <th class="px-4 py-3">Nama Motor</th>
                            <th class="px-4 py-3">Metode</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Unit Terjual</th>
                            <th class="px-4 py-3">Total Nilai</th>
                        @elseif($activeTab === 'sparepart')
                            <th class="px-4 py-3">Nama Sparepart</th>
                            <th class="px-4 py-3">Jumlah Terjual</th>
                            <th class="px-4 py-3">Total Nilai</th>
                        @elseif($activeTab === 'pembayaran')
                            <th class="px-4 py-3">No Order</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">DP</th>
                            <th class="px-4 py-3">Sisa Tagihan</th>
                            <th class="px-4 py-3">Total</th>
                            <th class="px-4 py-3">Metode</th>
                            <th class="px-4 py-3">Status Bayar</th>
                        @elseif($activeTab === 'kredit')
                            <th class="px-4 py-3">No Pengajuan</th>
                            <th class="px-4 py-3">No Order</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Leasing</th>
                            <th class="px-4 py-3">DP Awal</th>
                            <th class="px-4 py-3">DP Leasing</th>
                            <th class="px-4 py-3">Kekurangan DP</th>
                            <th class="px-4 py-3">Status</th>
                        @elseif($activeTab === 'stok')
                            <th class="px-4 py-3">Nama Produk</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Stok</th>
                            <th class="px-4 py-3">Status Stok</th>
                        @elseif($activeTab === 'customer')
                            <th class="px-4 py-3">Nama Customer</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">No Telepon</th>
                            <th class="px-4 py-3">Total Transaksi</th>
                            <th class="px-4 py-3">Total Pembelian</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($data['rows'] as $i => $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2">{{ $i + 1 }}</td>
                            @if($activeTab === 'penjualan')
                                <td class="px-4 py-2 font-medium">{{ $row->order_no }}</td>
                                <td class="px-4 py-2">{{ $row->buyer_name ?: ($row->user?->name ?? '-') }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($row->total, 0, ',', '.') }}</td>
                                <td class="px-4 py-2">{{ $row->status }}</td>
                                <td class="px-4 py-2">{{ $row->created_at?->format('d/m/Y') }}</td>
                            @elseif($activeTab === 'terlaris' || $activeTab === 'sparepart')
                                <td class="px-4 py-2 font-medium">{{ $row->name }}</td>
                                <td class="px-4 py-2">{{ $row->total_qty }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($row->total_value, 0, ',', '.') }}</td>
                            @elseif($activeTab === 'motor')
                                <td class="px-4 py-2 font-medium">{{ $row->name }}</td>
                                <td class="px-4 py-2">{{ strtoupper($row->purchase_type) }}</td>
                                <td class="px-4 py-2">{{ $row->status }}</td>
                                <td class="px-4 py-2">{{ $row->total_qty }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($row->total_value, 0, ',', '.') }}</td>
                            @elseif($activeTab === 'pembayaran')
                                <td class="px-4 py-2 font-medium">{{ $row->order_no }}</td>
                                <td class="px-4 py-2">{{ $row->buyer_name ?: ($row->user?->name ?? '-') }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($row->dp_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($row->remaining_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($row->total, 0, ',', '.') }}</td>
                                <td class="px-4 py-2">{{ strtoupper($row->payment_method ?? '-') }}</td>
                                <td class="px-4 py-2">{{ $row->payment_status }}</td>
                            @elseif($activeTab === 'kredit')
                                <td class="px-4 py-2 font-medium">{{ $row->application_no }}</td>
                                <td class="px-4 py-2">{{ $row->order?->order_no ?? '-' }}</td>
                                <td class="px-4 py-2">{{ $row->order?->buyer_name ?? $row->order?->user?->name ?? '-' }}</td>
                                <td class="px-4 py-2">{{ $row->leasing_name ?: '-' }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($row->initial_dp_amount ?? 0, 0, ',', '.') }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($row->leasing_dp_amount ?? 0, 0, ',', '.') }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($row->dp_shortfall_amount ?? 0, 0, ',', '.') }}</td>
                                <td class="px-4 py-2">{{ $row->status }}</td>
                            @elseif($activeTab === 'stok')
                                <td class="px-4 py-2 font-medium">{{ $row->name }}</td>
                                <td class="px-4 py-2">{{ $row->category?->name ?? '-' }}</td>
                                <td class="px-4 py-2">{{ $row->stock }}</td>
                                <td class="px-4 py-2">{{ $row->stock_status }}</td>
                            @elseif($activeTab === 'customer')
                                <td class="px-4 py-2 font-medium">{{ $row->name }}</td>
                                <td class="px-4 py-2">{{ $row->email }}</td>
                                <td class="px-4 py-2">{{ $row->phone ?? '-' }}</td>
                                <td class="px-4 py-2">{{ $row->orders_count }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($row->orders_sum_total ?? 0, 0, ',', '.') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-6 text-center text-gray-500">Tidak ada data untuk filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
