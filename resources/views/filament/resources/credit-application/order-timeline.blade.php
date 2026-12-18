@php
    $steps = collect($record->adminOrderTimeline());
    $done = $steps->where('done', true)->count();
    $total = $steps->where('skipped', false)->count();
    $stopped = $record->isRejected() || $record->stage === 'credit_cancelled';
    $heading = match (true) {
        $record->isRejected() => 'Pengajuan ditolak',
        $record->stage === 'credit_cancelled' => $record->refund_completed_at ? 'DP sudah dikembalikan' : 'Menunggu pengembalian DP',
        $record->isCompleted() => 'Kredit selesai',
        $record->stage === 'credit_documents' => 'Menunggu dokumen customer',
        $record->stage === 'documents_submitted' => 'Menunggu pengiriman ke leasing',
        default => $record->stageLabel(),
    };
@endphp
<div class="credit-track">
    <div class="ct-summary {{ $stopped ? 'ct-stopped' : ($record->isCompleted() ? 'ct-complete' : '') }}">
        <div class="ct-top">
            <div>
                <div class="ct-caption">Status pengajuan</div>
                <strong>{{ $heading }}</strong>
            </div>
            <span>{{ $done }} dari {{ $total }} selesai</span>
        </div>
        <div class="ct-meter" aria-hidden="true"><div style="width: {{ 100 * $done / $total }}%"></div></div>
    </div>
    <dl>
        <div><dt>No. pesanan</dt><dd>{{ $record->order?->order_no ?? 'Pesanan tidak tersedia' }}</dd></div>
        <div><dt>No. pengajuan</dt><dd>{{ $record->application_no }}</dd></div>
        <div><dt>Customer</dt><dd>{{ $record->order?->user?->name ?? '—' }}</dd></div>
        <div><dt>Leasing</dt><dd>{{ $record->leasing_name ?: 'Belum dipilih' }}</dd></div>
    </dl>
    <div class="ct-section"><h3>Progres pesanan</h3><span>Waktu dalam WIB</span></div>
    <ol>
        @foreach($steps as $step)
            <li @class(['ct-done' => $step['done'], 'ct-current' => $step['current']])
                @if($step['current']) aria-current="step" @endif>
                <span class="ct-node" aria-hidden="true">
                    @if($step['done'])
                        <x-heroicon-m-check />
                    @elseif($step['current'])
                        <x-heroicon-m-clock />
                    @elseif($step['skipped'])
                        <x-heroicon-m-minus />
                    @else
                        {{ $loop->iteration }}
                    @endif
                </span>
                <div class="ct-row">
                    <span>{{ $step['label'] }}</span>
                    @if($step['done'])
                        <time datetime="{{ $step['time']->toIso8601String() }}">
                            <span class="sr-only">Selesai </span>{{ $step['time']->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y · H:i') }}
                        </time>
                    @elseif($step['current'])
                        <span class="ct-now">Saat ini</span>
                    @elseif($step['skipped'])
                        <small>Tidak diperlukan</small>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</div>

<style>
    .credit-track { color:#182230; font-size:14px; line-height:1.45; overflow-wrap:anywhere }
    .credit-track .ct-summary { --accent:#c2410c; border-radius:12px; padding:16px; background:#fff7ed; color:var(--accent) }
    .credit-track .ct-stopped { --accent:#b42318; background:#fff1f0 }
    .credit-track .ct-complete { --accent:#047857; background:#ecfdf5 }
    .credit-track :is(.ct-top,.ct-section,.ct-row) { display:flex; align-items:center; justify-content:space-between; gap:6px 14px; flex-wrap:wrap }
    .credit-track .ct-caption { font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; margin-bottom:3px }
    .credit-track strong { font-size:17px; letter-spacing:-.02em; color:#182230 }
    .credit-track .ct-top>span { font-size:13px; font-weight:600 }
    .credit-track .ct-meter { height:5px; border-radius:8px; margin-top:12px; background:#0001; overflow:hidden }
    .credit-track .ct-meter div { height:100%; background:var(--accent); border-radius:inherit }
    .credit-track dl { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px 20px; margin:18px 4px }
    .credit-track :is(dt,.ct-section span,time,small) { color:#576476; font-size:12px; font-weight:400 }
    .credit-track dd { font-weight:600; margin-top:2px }
    .credit-track .ct-section { border-top:1px solid #e4e7ec; padding:16px 0 8px }
    .credit-track h3 { font-weight:650; font-size:15px }
    .credit-track li { display:flex; position:relative; align-items:center; gap:12px; padding:8px 4px; color:#637083; min-height:44px }
    .credit-track li:not(:last-child)::before { content:''; position:absolute; top:50%; left:15px; height:100%; width:2px; background:#e4e7ec }
    .credit-track li.ct-done::before { background:#a7dfcb }
    .credit-track .ct-node { flex:none; position:relative; display:grid; place-items:center; width:24px; height:24px; border-radius:50%; font-size:11px; font-weight:600; background:#f2f4f7; box-shadow:0 0 0 3px white }
    .credit-track .ct-node svg { width:16px; height:16px }
    .credit-track .ct-row { flex:1; min-width:0; gap:2px 10px }
    .credit-track time { font-variant-numeric:tabular-nums }
    .credit-track li.ct-done { color:#182230; font-weight:500 }
    .credit-track .ct-done .ct-node { background:#047857; color:white }
    .credit-track li.ct-current { color:#aa3909; font-weight:650 }
    .credit-track .ct-current .ct-node { background:#ea580c; color:white; box-shadow:0 0 0 4px #ffedd5 }
    .credit-track .ct-now { font-size:12px; background:#ffedd5; padding:3px 10px; border-radius:16px }
    @media(max-width:520px) {
        .credit-track { font-size:13px }
        .credit-track .ct-row { flex-direction:column; align-items:flex-start }
        .credit-track .ct-section span { font-size:11px }
        .credit-track .ct-summary { padding:12px }
    }
</style>
