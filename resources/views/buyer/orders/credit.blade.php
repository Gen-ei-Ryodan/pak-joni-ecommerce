<section class="panel" style="padding:18px;margin-bottom:16px;display:grid;gap:12px;" aria-labelledby="credit-heading">
    <div>
        <h2 id="credit-heading" style="margin:0;font-size:18px;">Pembelian Kredit</h2>
        <div class="muted">{{ $credit->application_no }} · {{ $credit->stageLabel() }}</div>
    </div>

    @if($credit->status === \App\Models\CreditApplication::STATUS_REFUND)
        <p style="margin:0;">{{ $credit->refund_completed_at ? 'Pengembalian DP sudah dicatat.' : 'DP awal akan dikembalikan secara manual oleh dealer.' }}</p>
    @elseif($credit->stage === 'initial_dp')
        <div>DP awal <strong>Rp {{ number_format((float) $credit->initial_dp_amount, 0, ',', '.') }}</strong></div>
        <div><a class="btn btn-primary" href="{{ route('buyer.checkout.finish', $order->id) }}">Bayar DP via QRIS OCBC</a></div>
    @else
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="btn" href="{{ route('buyer.orders.spk', ['order' => $order->order_no, 'download' => 1]) }}">Unduh SPK</a>
            <a class="btn" href="{{ route('buyer.orders.receipt', ['order' => $order->order_no, 'type' => 'dp']) }}">Kwitansi DP Awal</a>
        </div>
        @if($order->isFullyPaid())
            <a class="btn" style="justify-self:start;" href="{{ route('buyer.orders.receipt', ['order' => $order->order_no, 'type' => 'full']) }}">Kwitansi Pelunasan Leasing</a>
        @endif
        @if($credit->simulation_revision)
            <div style="padding:12px;border:1px solid var(--line);border-radius:8px;">
                <strong>Simulasi {{ $credit->leasing_name }}</strong>
                @if($credit->simulation_approved_at)
                    <span class="muted">· Disetujui {{ $credit->simulation_approved_at->format('d/m/Y') }}</span>
                @endif
                <div>Harga pesanan Rp {{ number_format($credit->orderValue(), 0, ',', '.') }}</div>
                <div>DP awal yang sudah dibayar Rp {{ number_format((float) $credit->initial_dp_amount, 0, ',', '.') }}</div>
                <div>DP simulasi Rp {{ number_format((float) $credit->simulation_dp, 0, ',', '.') }}</div>
                <div>Bunga flat {{ number_format((float) $credit->annual_rate, 2, ',', '.') }}% per tahun · Biaya lain Rp {{ number_format((float) $credit->additional_fees, 0, ',', '.') }}</div>
                <div><strong>Estimasi Rp {{ number_format((float) $credit->monthly_installment, 0, ',', '.') }}/bulan</strong> selama {{ $credit->credit_tenor }} bulan</div>
                @if($credit->stage === 'simulation_review')
                    <form method="post" action="{{ route('buyer.credit.decide', ['order' => $order->order_no]) }}" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $credit->simulation_revision }}">
                        <button class="btn btn-primary" name="decision" value="approve">Setujui Simulasi</button>
                        <button class="btn" name="decision" value="cancel" onclick="return confirm('Batalkan pengajuan dan minta pengembalian DP?')">Tolak dan Batalkan</button>
                    </form>
                @endif
            </div>
        @endif

        @if($credit->stage === 'credit_documents')
            <strong>Dokumen persyaratan leasing</strong>
            <span class="muted">PDF, JPG, atau PNG. Maksimal 5 MB per file.</span>
            @foreach(\App\Models\CreditApplication::DOCUMENTS as $slot => $label)
                <form method="post" action="{{ route('buyer.credit.upload', ['order' => $order->order_no]) }}" enctype="multipart/form-data" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    @csrf
                    <input type="hidden" name="slot" value="{{ $slot }}">
                    <label for="credit-{{ $slot }}" style="min-width:190px;">{{ $label }} @if(isset($credit->documents[$slot])) ✓ @endif</label>
                    <input id="credit-{{ $slot }}" name="document" type="file" accept=".pdf,.jpg,.jpeg,.png" required>
                    <button class="btn">{{ isset($credit->documents[$slot]) ? 'Ganti' : 'Unggah' }}</button>
                </form>
            @endforeach
        @endif

        @if($credit->leasing_dp_amount !== null)
            <div style="padding:12px;border:1px solid var(--line);border-radius:8px;">
                <strong>DP dari leasing Rp {{ number_format((float) $credit->leasing_dp_amount, 0, ',', '.') }}</strong>
                <div>Kekurangan DP Rp {{ number_format((float) $credit->dp_shortfall_amount, 0, ',', '.') }}</div>
                @if($credit->stage === 'dp_shortfall')
                    <p>Transfer manual ke rekening yang diberikan admin Jomoto, lalu unggah bukti transfer.</p>
                    <form method="post" action="{{ route('buyer.credit.upload', ['order' => $order->order_no]) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="slot" value="transfer">
                        <label for="credit-transfer">Bukti transfer</label>
                        <input id="credit-transfer" name="document" type="file" accept=".pdf,.jpg,.jpeg,.png" required>
                        <button class="btn btn-primary">Kirim Bukti</button>
                    </form>
                @elseif($credit->stage === 'shortfall_review')
                    <div>Bukti transfer sedang diperiksa admin.</div>
                @elseif($credit->shortfall_paid_at)
                    <div>DP sesuai ketentuan leasing sudah terpenuhi.</div>
                @endif
            </div>
        @endif
    @endif
</section>
