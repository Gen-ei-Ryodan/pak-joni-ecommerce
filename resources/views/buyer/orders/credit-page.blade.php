@extends('layouts.buyer-dashboard')

@section('title', 'Pesanan Kredit')

@section('dashboard-content')
    @php
        $titles = [
            'pesanan' => 'Informasi Pesanan dan DP Awal',
            'simulasi' => 'Simulasi Kredit',
            'dokumen' => 'Unggah dan Pengajuan Dokumen Kredit',
            'kekurangan-dp' => 'Pembayaran Kekurangan DP',
            'penyelesaian' => 'Penyelesaian Transaksi dan Penyerahan Unit',
        ];
        $number = array_search($page, array_keys($titles), true) + 1;
        $cancelled = $credit->stage === 'credit_cancelled' || $order->status === 'cancelled';
        $message = match (true) {
            $cancelled && $credit->stage !== 'credit_cancelled' => 'Pesanan ini sudah dibatalkan.',
            $credit->stage === 'credit_documents' && $credit->hasRequiredDocuments() =>
                Route::has('buyer.credit.submit') ? 'Dokumen wajib lengkap. Periksa kembali lalu ajukan dokumen Anda.' : 'Dokumen wajib lengkap. Mohon tunggu admin meneruskan pengajuan Anda ke leasing.',
            $page === 'penyelesaian' && ! $cancelled && $order->status === 'shipped' => 'Unit sudah dikirim. Konfirmasikan penerimaan setelah unit Anda terima.',
            $credit->stage === 'leasing_invoice' => 'DP sudah terpenuhi. Dealer akan mengajukan tagihan pelunasan ke leasing.',
            $credit->stage === 'leasing_settlement' => 'Tagihan sudah diajukan. Dealer sedang menunggu pelunasan dari leasing.',
            default => $credit->buyerStatusMessage(),
        };
    @endphp
    <div class="credit-detail">
        <header>
            <a href="{{ route('buyer.orders.index') }}">← Pesanan saya</a>
            <span class="muted">{{ $order->order_no }}</span>
        </header>
        @unless($cancelled)
            <ol aria-label="Tahap pembelian">
                @foreach(['Pesanan', 'Simulasi', 'Dokumen', 'Sisa DP', 'Selesai'] as $label)
                    <li class="{{ $loop->iteration < $number ? 'past' : '' }}" @if($loop->iteration === $number) aria-current="step" @endif>
                        <b>{{ $loop->iteration < $number ? '✓' : $loop->iteration }}</b>{{ $label }}
                    </li>
                @endforeach
            </ol>
        @endunless
        <section class="panel credit-panel">
            <h1>{{ $cancelled ? 'Pengajuan dibatalkan' : $titles[$page] }}</h1>
            <div class="credit-message" role="status">
                @if(!$cancelled || $credit->stage === 'credit_cancelled')
                    <strong>{{ $credit->buyerStatusLabel() }}</strong>
                @endif
                <p>{{ $message }}</p>
            </div>
            @if($cancelled)
                {{-- Status pengembalian ditampilkan melalui pesan tahap. --}}
            @elseif($page === 'pesanan')
                @foreach($order->items as $item)
                    <div>{{ $item->name }} {{ $item->variant_name ? '· '.$item->variant_name : '' }} · {{ $item->quantity }} unit</div>
                @endforeach
                <p>Harga pesanan <strong>Rp {{ number_format($credit->orderValue(), 0, ',', '.') }}</strong></p>
                <p>DP awal <strong>Rp {{ number_format((float) $credit->initial_dp_amount, 0, ',', '.') }}</strong></p>
                <a class="btn btn-primary" href="{{ route('buyer.checkout.finish', $order->id) }}">Bayar DP via QRIS OCBC</a>
            @elseif($page === 'simulasi')
                @if($credit->stage === 'simulation_review' && $credit->simulation_revision)
                    <div class="credit-data">
                        <strong>{{ $credit->leasing_name }}</strong>
                        <div>Harga pesanan Rp {{ number_format($credit->orderValue(), 0, ',', '.') }}</div>
                        <div>DP awal Rp {{ number_format((float) $credit->initial_dp_amount, 0, ',', '.') }}</div>
                        <div>DP simulasi Rp {{ number_format((float) $credit->simulation_dp, 0, ',', '.') }}</div>
                        <div>Bunga flat {{ number_format((float) $credit->annual_rate, 2, ',', '.') }}% per tahun</div>
                        <div>Biaya tambahan Rp {{ number_format((float) $credit->additional_fees, 0, ',', '.') }}</div>
                        <strong>Rp {{ number_format((float) $credit->monthly_installment, 0, ',', '.') }} per bulan selama {{ $credit->credit_tenor }} bulan</strong>
                    </div>
                @endif
                @if($credit->stage === 'simulation_review')
                    <form method="post" action="{{ route('buyer.credit.decide', $order->order_no) }}" class="credit-actions">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $credit->simulation_revision }}">
                        <button class="btn btn-primary" name="decision" value="approve">Setujui Simulasi</button>
                        <button class="btn" name="decision" value="cancel" onclick="return confirm('Batalkan pengajuan dan minta pengembalian DP?')">Tolak dan Batalkan</button>
                    </form>
                @endif
            @elseif($page === 'dokumen')
                @include('buyer.orders.credit-documents')
                @if(Route::has('buyer.credit.submit') && $credit->stage === 'credit_documents' && $credit->hasRequiredDocuments())
                    <form method="post" action="{{ route('buyer.credit.submit', $order->order_no) }}">
                        @csrf
                        <button class="btn btn-primary" type="submit">Ajukan Dokumen</button>
                    </form>
                @endif
            @elseif($page === 'kekurangan-dp')
                <p>Nominal kekurangan DP <strong>Rp {{ number_format((float) $credit->dp_shortfall_amount, 0, ',', '.') }}</strong></p>
                @if($credit->stage === 'dp_shortfall' && ! Route::has('buyer.credit.shortfall.qr'))
                    <p>Transfer manual ke rekening yang diberikan admin Jomoto, lalu unggah bukti transfer.</p>
                    <form method="post" action="{{ route('buyer.credit.upload', ['order' => $order->order_no]) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="slot" value="transfer">
                        <label for="credit-transfer">Bukti transfer</label>
                        <input id="credit-transfer" name="document" type="file" accept=".pdf,.jpg,.jpeg,.png" required>
                        <button class="btn btn-primary">Kirim Bukti</button>
                    </form>
                @elseif($credit->stage === 'dp_shortfall')
                    <button class="btn btn-primary" id="shortfall-pay" type="button">Bayar dengan QRIS OCBC</button>
                    <div id="shortfall-qr" hidden style="background:white;padding:12px;width:264px;margin:12px auto;"></div>
                    <p id="shortfall-hint" role="status"></p>
                    @push('scripts')
                        @include('partials.qrcode-loader')
                        <script>
                            (() => {
                                const button = document.getElementById('shortfall-pay');
                                const qr = document.getElementById('shortfall-qr');
                                const hint = document.getElementById('shortfall-hint');
                                let timer;
                                async function poll(deadline) {
                                    try {
                                        const response = await fetch(@json(route('buyer.credit.shortfall.status', $order->order_no)), {headers: {Accept: 'application/json'}});
                                        const data = await response.json();
                                        if (response.ok && data.paid) { location.reload(); return; }
                                    } catch (_) {}
                                    if (Date.now() < deadline) {
                                        timer = setTimeout(() => poll(deadline), 8000);
                                    } else {
                                        qr.hidden = true;
                                        hint.textContent = 'QR kedaluwarsa. Silakan buat QR baru.';
                                        button.disabled = false;
                                    }
                                }
                                button.addEventListener('click', async () => {
                                    clearTimeout(timer);
                                    button.disabled = true;
                                    hint.textContent = 'Membuat QRIS...';
                                    try {
                                        const response = await fetch(@json(route('buyer.credit.shortfall.qr', $order->order_no)), {
                                            method: 'POST', headers: {Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())}
                                        });
                                        const data = await response.json();
                                        if (!response.ok) throw new Error(data.error || 'QRIS belum tersedia.');
                                        if (data.paid) { location.reload(); return; }
                                        qr.replaceChildren();
                                        qrCodeReady(() => {
                                            if (typeof QRCode === 'undefined') {
                                                hint.textContent = 'Penyedia QR belum tersedia. Muat ulang halaman.';
                                                button.disabled = false;
                                                return;
                                            }
                                            new QRCode(qr, {text: data.qr_content, width: 240, height: 240, correctLevel: QRCode.CorrectLevel.M});
                                            qr.hidden = false;
                                            hint.textContent = 'Scan QRIS untuk membayar kekurangan DP.';
                                            timer = setTimeout(() => poll(Date.parse(data.expires_at)), 8000);
                                        });
                                    } catch (error) {
                                        hint.textContent = error.message;
                                        button.disabled = false;
                                    }
                                });
                            })();
                        </script>
                    @endpush
                @endif
            @else
                @if($credit->initial_dp_at)
                    <a class="btn" href="{{ route('buyer.orders.receipt', ['order' => $order->order_no, 'type' => 'dp']) }}">Kwitansi DP Awal</a>
                @endif
                @if($credit->stage === 'credit_complete' && $order->is_admin_verified)
                    <div class="credit-actions">
                        <a class="btn" href="{{ route('buyer.orders.motor-invoice', $order->order_no) }}">Cetak Faktur Kendaraan</a>
                        <a class="btn" href="{{ route('buyer.orders.spk', $order->order_no) }}">Cetak SPK</a>
                    </div>
                @endif
                @if(Route::has('buyer.credit.shortfall.receipt') && $credit->shortfall_paid_at && $credit->shortfallPayment()?->paid_at)
                    <a class="btn" href="{{ route('buyer.credit.shortfall.receipt', $order->order_no) }}">Download Kwitansi Kekurangan DP</a>
                @endif
                @if($order->status === 'shipped')
                    <form method="post" action="{{ route('buyer.orders.confirmReceived', $order->order_no) }}">
                        @csrf
                        <button class="btn btn-primary">Unit Sudah Diterima</button>
                    </form>
                @endif
            @endif
        </section>
    </div>
    <style>
        .credit-detail{max-width:860px;margin:auto;display:grid;grid-template-columns:minmax(0,1fr);gap:22px;overflow-wrap:anywhere}
        .credit-detail>header,.credit-actions{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
        .credit-detail>ol{display:grid;grid-template-columns:repeat(5,1fr);list-style:none;margin:0;padding:0;font-size:clamp(10px,2vw,14px);color:var(--muted)}
        .credit-detail>ol li{text-align:center;position:relative}
        .credit-detail>ol li:not(:last-child):after{content:"";position:absolute;left:calc(50% + 19px);right:calc(-50% + 19px);top:15px;height:2px;background:var(--line)}
        .credit-detail>ol b{display:grid;place-items:center;margin:0 auto 6px;border-radius:50%;width:32px;height:32px;background:#e2e8f0;color:#475569}
        .credit-detail>ol .past b{background:#dcfce7;color:#166534}
        .credit-detail>ol [aria-current] b{background:#bd4808;color:white}
        .credit-detail>ol [aria-current]{font-weight:700;color:inherit}
        .credit-panel,.credit-data{display:grid;gap:16px;grid-template-columns:minmax(0,1fr);padding:clamp(14px,3vw,28px);border:1px solid var(--line);border-radius:16px}
        .credit-panel h1,.credit-panel p{margin:0}
        .credit-panel h1{font-size:clamp(20px,3vw,26px);line-height:1.3}
        .credit-message{padding:16px;border-radius:12px;background:#fff7ed;color:#87370d;line-height:1.55}
        .credit-message p{margin-top:4px}
        .credit-data{gap:10px}
        .credit-panel input{max-width:100%}
        .credit-panel>form:not(.credit-actions){display:grid;gap:12px;min-width:0}
        @media(max-width:960px){
            .dash-grid:has(.credit-detail)>.sidebar{display:none}
            .dash-grid>.content:has(.credit-detail){padding:0;border:0;background:transparent}
            .credit-detail{gap:18px}
            .credit-detail>header{font-size:14px;gap:6px}
            .credit-detail>header a{display:flex;align-items:center;min-height:44px}
            .credit-detail>ol{font-size:clamp(11px,3vw,14px)}
            .credit-detail>ol li{white-space:nowrap}
            .credit-panel .btn{min-height:46px;white-space:normal;text-align:center}
            .credit-panel input[type=file]{width:100%;min-width:0;font-size:14px}
            .credit-panel input::file-selector-button{min-height:44px;padding:8px;border:1px solid var(--line);border-radius:8px}
            .credit-data{font-size:15px;line-height:1.5}
            .credit-message{padding:14px;font-size:15px}
            #shortfall-qr{max-width:100%;box-sizing:border-box}
            #shortfall-qr img,#shortfall-qr canvas{max-width:100%;height:auto!important}
        }
        @media(max-width:600px){
            .credit-actions>*,.credit-panel .credit-file-form .btn{width:100%}
            .credit-panel .credit-file-form{display:grid;grid-template-columns:minmax(0,1fr);gap:8px}
            .credit-panel .credit-file-meta{flex-basis:115px}
            .credit-panel .credit-file-row{padding:12px}
            .credit-panel .credit-file-meta a{display:inline-block;padding:6px 0}
            .credit-panel .credit-file-form .btn{background:#edf4ff;color:#144da0;border-color:#c3d7f8}
        }
    </style>
@endsection
