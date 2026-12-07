@extends('layouts.buyer-dashboard')

@section('title', 'Order Detail')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/order-detail.css') }}">
@endpush

@section('dashboard-content')
    @if($order->creditApplication?->usesInitialQr())
        @include('buyer.orders.credit', ['credit' => $order->creditApplication])
    @elseif($order->isCredit() && $order->status !== 'cancelled' && ! $order->creditApplication?->isCompleted())
        <div class="payment-banner">
            <div>
                <div style="font-weight:600;font-size:14px;">Pembelian Kredit</div>
                <div class="muted" style="margin-top:4px;font-size:13px;">
                    @if($order->creditApplication)
                        Tahap saat ini:
                        <strong>{{ \App\Models\CreditApplication::stageLabelStatic($order->creditApplication->stage) }}</strong>
                        — {{ \App\Models\CreditApplication::stageDescription($order->creditApplication->stage) }}.
                    @else
                        Pengajuan kredit sedang diproses oleh dealer.
                    @endif
                    DP dibayarkan ke dealer setelah nominal ditentukan leasing, pelunasan dibayarkan oleh leasing.
                </div>
            </div>
        </div>
    @elseif($order->status === 'unpaid' && $order->payment_status === 'pending')
        <div class="payment-banner" id="payment-banner">
            <div>
                <div style="font-weight:600;font-size:14px;">Menunggu Pembayaran</div>
                <div class="muted" style="margin-top:4px;font-size:13px;" id="payment-banner-text">Selesaikan pembayaran Anda untuk memproses pesanan ini.</div>
            </div>
            <button id="pay-button" class="btn btn-primary" type="button" style="flex-shrink:0;">Bayar Sekarang</button>
        </div>
        <div id="reopen-hint" style="display:none;background:rgba(255,193,7,0.12);border:1px solid rgba(255,193,7,0.3);border-radius:8px;padding:8px 12px;margin-bottom:12px;font-size:13px;color:#856404;text-align:center;">
            Pop-up pembayaran ditutup. Klik "Bayar Sekarang" untuk membukanya kembali.
        </div>

        <div id="qris-modal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;padding:16px;">
            <div class="panel" style="max-width:400px;width:100%;padding:22px 20px;text-align:center;position:relative;max-height:92vh;overflow:auto;">
                <button id="qris-close-x" type="button" aria-label="Tutup" style="position:absolute;top:8px;right:10px;background:none;border:none;font-size:24px;line-height:1;color:var(--muted);cursor:pointer;padding:4px 8px;">&times;</button>
                <div style="font-weight:700;font-size:16px;">Pembayaran QRIS</div>
                <div class="muted" style="font-size:13px;margin-top:4px;">{{ $order->order_no }}</div>
                <div style="color:var(--accent);font-weight:700;font-size:22px;margin-top:8px;">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</div>

                <div id="qris-payment" style="margin-top:16px;text-align:center;">
                    <div id="qris-countdown" style="display:none;margin-bottom:10px;padding:8px 12px;border-radius:10px;background:rgba(255,255,255,0.05);border:1px solid var(--line);font-family:var(--mono);font-size:14px;font-weight:700;letter-spacing:1px;">
                        Sisa Waktu Pembayaran: <span id="qris-countdown-value">03:00</span>
                    </div>
                    <div id="qris-code" style="background:#fff;padding:12px;width:264px;min-height:264px;margin:0 auto;display:flex;align-items:center;justify-content:center;"></div>
                    <div id="qris-hint" class="muted" style="font-size:12px;margin-top:10px;">Scan QRIS untuk membayar.</div>
                </div>

                <div style="display:flex;gap:8px;margin-top:16px;">
                    <button id="qris-download" class="btn" type="button" style="display:none;flex:1;">Download QR</button>
                    <button id="qris-close-btn" class="btn btn-primary" type="button" style="flex:1;">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if($order->isCashVehicle() && $order->isDpPaid() && (float) $order->remaining_amount > 0)
        @php($rpRemaining = number_format((float) $order->remaining_amount, 0, ',', '.'))
        @php($rpDp = number_format((float) $order->dp_amount, 0, ',', '.'))
        <div style="background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.3);border-radius:10px;padding:14px 18px;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div>
                <div style="font-weight:700;font-size:14px;color:#b45309;">Pembayaran Tahap 1 (DP Rp {{ $rpDp }}) Berhasil ✓</div>
                <div class="muted" style="font-size:12.5px;margin-top:2px;">
                    SPK & Kwitansi DP siap dicetak. Sisa tagihan pelunasan: <strong>Rp {{ $rpRemaining }}</strong>.
                </div>
            </div>
            @if($order->hasTransferProof())
                <span style="flex-shrink:0;display:inline-flex;align-items:center;gap:8px;padding:8px 16px;border-radius:8px;background:rgba(59,130,246,0.1);border:1px solid rgba(59,130,246,0.3);color:#2563eb;font-size:13px;font-weight:600;">
                    Bukti Transfer Terunggah — Menunggu Verifikasi Admin
                </span>
            @else
                <button type="button" class="btn btn-primary" id="btn-pelunasan" style="flex-shrink:0;">
                    Bayar Pelunasan (Rp {{ $rpRemaining }})
                </button>
            @endif
        </div>

        @if($errors->any())
            <div style="background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.3);border-radius:10px;padding:12px 16px;margin-bottom:16px;font-size:13px;color:#dc2626;">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @unless($order->hasTransferProof())
            <div id="pelunasan-panel" style="display:none;background:rgba(59,130,246,0.06);border:1px solid rgba(59,130,246,0.3);border-radius:10px;padding:16px 18px;margin-bottom:16px;">
                <div style="font-weight:700;font-size:14px;color:#1d4ed8;">Pembayaran Pelunasan (Transfer Bank)</div>
                <div class="muted" style="font-size:13px;margin-top:6px;">Silahkan melakukan pembayaran ke nomor rekening berikut:</div>
                <div style="margin-top:8px;padding:10px 14px;background:#fff;border:1px solid #cbd5e1;border-radius:8px;font-weight:700;font-size:14px;letter-spacing:0.2px;color:#0f172a;">
                    Bank BCA 2141703333 a.n. CV. JOWIMAR MANDIRI MAKMUR
                </div>
                <div style="margin-top:8px;font-size:13px;color:#334155;">
                    Nominal kekurangan (pelunasan): <strong style="color:#b45309;font-size:15px;">Rp {{ $rpRemaining }}</strong>
                </div>
                <form method="post" action="{{ route('buyer.orders.payRemaining', $order->order_no) }}" enctype="multipart/form-data" style="margin-top:14px;display:grid;gap:10px;max-width:520px;">
                    @csrf
                    <div>
                        <label for="transfer_proof" style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;">Upload Bukti Transfer</label>
                        <input type="file" id="transfer_proof" name="transfer_proof" accept="image/png,image/jpeg" required style="width:100%;padding:8px 10px;border:1px solid var(--line);border-radius:6px;background:transparent;color:inherit;">
                        <div class="muted" style="font-size:11.5px;margin-top:4px;">Format file: JPG, PNG, atau JPEG (maks. 5MB). Pastikan nominal dan nomor rekening terlihat jelas.</div>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="submit" class="btn btn-primary">Kirim Bukti Transfer</button>
                        <button type="button" class="btn" id="btn-pelunasan-batal">Batal</button>
                    </div>
                </form>
            </div>
            <script>
                (function () {
                    var panel = document.getElementById('pelunasan-panel');
                    var openBtn = document.getElementById('btn-pelunasan');
                    var closeBtn = document.getElementById('btn-pelunasan-batal');
                    if (!panel) return;
                    if (openBtn) openBtn.addEventListener('click', function () {
                        panel.style.display = 'block';
                        panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    });
                    if (closeBtn) closeBtn.addEventListener('click', function () { panel.style.display = 'none'; });
                    @if($errors->any())
                    panel.style.display = 'block';
                    @endif
                })();
            </script>
        @endunless
    @endif

    @if(! $order->is_admin_verified)
        <div style="background: rgba(59, 130, 246, 0.1); border: 1px solid rgba(59, 130, 246, 0.3); border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-size: 13.5px; color: #60a5fa; display: flex; align-items: center; gap: 10px;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <div>
                <strong>Dokumen Faktur & SPK sedang dalam proses verifikasi dan pengisian data nomor rangka/mesin oleh Admin Dealer.</strong>
                Tombol cetak akan aktif otomatis setelah verifikasi selesai.
            </div>
        </div>
    @endif

    <div class="order-detail-grid">
        {{-- LEFT COLUMN --}}
        <div style="display:grid;gap:20px;">
            {{-- Header --}}
            <div class="order-header">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
                    <div>
                        <div class="order-id">{{ $order->order_no }}</div>
                        <div class="order-meta">
                            <div class="order-meta-item">
                                <span class="order-meta-label">Date</span>
                                <span>{{ $order->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            @if($order->paid_at)
                                <div class="order-meta-item">
                                    <span class="order-meta-label">Paid</span>
                                    <span>{{ $order->paid_at->format('d M Y, H:i') }}</span>
                                </div>
                            @endif
                            <div class="order-meta-item">
                                <span class="order-meta-label">Payment</span>
                                <span class="badge {{ $order->paymentStatusBadge() }}">{{ $order->payment_status }}</span>
                            </div>
                            <div class="order-meta-item">
                                <span class="order-meta-label">Faktur Pajak</span>
                                @if($order->needs_tax_invoice)
                                    <span class="badge bg-blue" style="font-size:11px;">Dibutuhkan</span>
                                @else
                                    <span class="badge bg-gray" style="font-size:11px;">Tidak Dibutuhkan</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                        <span class="badge {{ $order->statusBadge() }}" style="font-size:13px;padding:6px 16px;">{{ $order->statusLabel() }}</span>

                        {{-- DOKUMEN SEPEDA MOTOR & ATV CASH (2-TAHAP: DP & PELUNASAN) --}}
                        @if($order->isCashVehicle())
                            {{-- Kwitansi DP: Aktif setelah DP dibayar --}}
                            @if($order->isDpPaid() || $order->isFullyPaid() || $order->paid_at)
                                <a class="btn btn-outline" href="{{ route('buyer.orders.receipt', ['order' => $order->order_no, 'type' => 'dp']) }}" target="_blank" style="flex-shrink:0;display:inline-flex;align-items:center;gap:6px;">
                                    Cetak Kwitansi DP
                                </a>
                            @endif

                            {{-- SPK: Terbit & aktif segera setelah pembayaran DP berhasil --}}
                            @if($order->isDpPaid() || $order->isFullyPaid() || $order->paid_at)
                                <a class="btn btn-outline" href="{{ route('buyer.orders.spk', $order->order_no) }}" target="_blank" style="flex-shrink:0;display:inline-flex;align-items:center;gap:6px;">
                                    Cetak SPK
                                </a>
                            @else
                                <button class="btn btn-outline" type="button" disabled style="opacity:0.5;cursor:not-allowed;flex-shrink:0;" title="SPK terbit setelah pembayaran DP berhasil">
                                    Cetak SPK
                                </button>
                            @endif

                            {{-- Faktur Motor & Kwitansi Pelunasan: Aktif setelah pelunasan berhasil --}}
                            @if($order->isFullyPaid())
                                @if($order->is_admin_verified)
                                    <a class="btn btn-outline" href="{{ route('buyer.orders.motor-invoice', $order->order_no) }}" target="_blank" style="flex-shrink:0;display:inline-flex;align-items:center;gap:6px;">
                                        Cetak Faktur Motor
                                    </a>
                                @else
                                    <button class="btn btn-outline" type="button" disabled style="opacity:0.5;cursor:not-allowed;flex-shrink:0;" title="Dokumen sedang diverifikasi oleh admin dealer">
                                        Cetak Faktur Motor
                                    </button>
                                @endif
                                <a class="btn btn-outline" href="{{ route('buyer.orders.receipt', ['order' => $order->order_no, 'type' => 'full']) }}" target="_blank" style="flex-shrink:0;display:inline-flex;align-items:center;gap:6px;">
                                    Cetak Kwitansi Pelunasan
                                </a>
                            @else
                                <button class="btn btn-outline" type="button" disabled style="opacity:0.5;cursor:not-allowed;flex-shrink:0;" title="Faktur motor dapat dicetak setelah pelunasan berhasil">
                                    Cetak Faktur Motor (Menunggu Pelunasan)
                                </button>
                            @endif

                        @elseif($order->creditApplication?->usesInitialQr())
                            @if($order->isFullyPaid() && $order->is_admin_verified)
                                <a class="btn btn-outline" href="{{ route('buyer.orders.motor-invoice', $order->order_no) }}">Cetak Faktur Kendaraan</a>
                            @endif
                        @elseif($order->hasVehicle())
                            {{-- Kendaraan Kredit --}}
                            @if($order->is_admin_verified)
                                <a class="btn btn-outline" href="{{ route('buyer.orders.motor-invoice', $order->order_no) }}" target="_blank" style="flex-shrink:0;display:inline-flex;align-items:center;gap:6px;">
                                    Cetak Faktur Motor
                                </a>
                                <a class="btn btn-outline" href="{{ route('buyer.orders.spk', $order->order_no) }}" target="_blank" style="flex-shrink:0;display:inline-flex;align-items:center;gap:6px;">
                                    Cetak SPK
                                </a>
                            @else
                                <button class="btn btn-outline" type="button" disabled style="opacity:0.5;cursor:not-allowed;flex-shrink:0;" title="Dokumen sedang diverifikasi oleh admin dealer">
                                    Cetak Faktur Motor
                                </button>
                                <button class="btn btn-outline" type="button" disabled style="opacity:0.5;cursor:not-allowed;flex-shrink:0;" title="Dokumen sedang diverifikasi oleh admin dealer">
                                    Cetak SPK
                                </button>
                            @endif
                            @if($order->payment_status === 'paid' || $order->status === 'paid' || $order->paid_at)
                                <a class="btn btn-outline" href="{{ route('buyer.orders.receipt', $order->order_no) }}" target="_blank" style="flex-shrink:0;display:inline-flex;align-items:center;gap:6px;">
                                    Cetak Kwitansi
                                </a>
                            @endif
                        @endif

                        {{-- Sparepart Invoice --}}
                        @if($order->hasParts())
                            @if($order->is_admin_verified)
                                <a class="btn btn-outline" href="{{ route('buyer.orders.parts-invoice', $order->order_no) }}" target="_blank" style="flex-shrink:0;display:inline-flex;align-items:center;gap:6px;">
                                    Cetak Faktur Sukucadang
                                </a>
                            @else
                                <button class="btn btn-outline" type="button" disabled style="opacity:0.5;cursor:not-allowed;flex-shrink:0;" title="Dokumen sedang diverifikasi oleh admin dealer">
                                    Cetak Faktur Sukucadang
                                </button>
                            @endif
                            @if(! $order->hasVehicle() && ($order->payment_status === 'paid' || $order->status === 'paid' || $order->paid_at))
                                <a class="btn btn-outline" href="{{ route('buyer.orders.receipt', $order->order_no) }}" target="_blank" style="flex-shrink:0;display:inline-flex;align-items:center;gap:6px;">
                                    Cetak Kwitansi
                                </a>
                            @endif
                        @endif
                        <a class="btn" href="{{ route('buyer.orders.index') }}" style="flex-shrink:0;">Back</a>
                    </div>
                </div>
            </div>

            {{-- Shipping / Pickup Info --}}
            <div class="shipping-card">
                @if($order->isDealerPickup())
                    <div class="card-title-sm">Pengambilan</div>
                    <div class="shipping-name">Ambil di Dealer / Workshop</div>
                    <div class="shipping-detail">
                        Barang dapat diambil langsung di dealer/workshop kami.<br>
                        <span style="color:#4ade80;font-weight:500;">Gratis Ongkir</span>
                    </div>
                @else
                    <div class="card-title-sm">Shipping Address</div>
                    @php($addr = $order->address_snapshot)
                    <div class="shipping-name">{{ $addr['recipient_name'] ?? '-' }}</div>
                    <div class="shipping-detail">
                        {{ $addr['phone'] ?? '-' }}<br>
                        {{ $addr['address_line1'] ?? '-' }}{{ !empty($addr['address_line2']) ? ', '.$addr['address_line2'] : '' }}<br>
                        {{ $addr['city'] ?? '-' }}, {{ $addr['province'] ?? '-' }} {{ $addr['postal_code'] ?? '' }}
                    </div>
                    @if($order->shipping_courier)
                        <div class="shipping-courier-badge">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                            {{ $order->shipping_courier }}
                            @if($order->shipping_receipt)
                                — {{ $order->shipping_receipt }}
                            @endif
                        </div>
                    @endif
                @endif
            </div>

            {{-- SPK & Document Data --}}
            @if($order->hasVehicle())
                <div class="shipping-card" style="border-left: 3px solid #3b82f6;">
                    <div class="card-title-sm" style="color:#2563eb;">Data Dokumen SPK & Administrasi STNK/BPKB</div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:12px;margin-top:8px;font-size:13px;">
                        <div>
                            <span class="order-meta-label">Nama Pemesan:</span>
                            <div style="font-weight:600;">{{ $order->buyer_name ?: ($order->user->name ?? '-') }}</div>
                        </div>
                        <div>
                            <span class="order-meta-label">Telepon Pemesan:</span>
                            <div>{{ $order->buyer_phone ?: ($order->user->phone ?? '-') }}</div>
                        </div>
                        <div>
                            <span class="order-meta-label">Nomor KTP (NIK):</span>
                            <div>{{ $order->buyer_nik ?: ($order->user->ktp_no ?? '-') }}</div>
                        </div>
                        <div>
                            <span class="order-meta-label">Nama di STNK/BPKB:</span>
                            <div style="font-weight:600;">{{ $order->stnk_name ?: '-' }}</div>
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <span class="order-meta-label">Alamat di STNK/BPKB:</span>
                            <div>{{ $order->stnk_address ?: '-' }}</div>
                        </div>
                        @if($order->ktp_image_path)
                            <div style="grid-column: 1 / -1;display:flex;align-items:center;gap:8px;color:#059669;font-weight:500;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                <span>Foto KTP Customer telah terunggah dan diverifikasi oleh sistem</span>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Items --}}
            <div class="sidebar-card">
                <div class="card-title-sm">Items ({{ $order->items->count() }})</div>
                <div>
                    @foreach ($order->items as $it)
                        <div class="item-card-modern">
                            <div class="item-thumb">
                                @if($it->itemable_type === 'App\Models\PartVariant')
                                    @if($it->itemable && $it->itemable->part && $it->itemable->part->thumbnail_path)
                                        <img src="{{ image_url($it->itemable->part->thumbnail_path) }}" alt="">
                                    @endif
                                @elseif($it->itemable_type === 'App\Models\ItemColor')
                                    @if($it->itemable && $it->itemable->item && $it->itemable->item->thumbnail_path)
                                        <img src="{{ image_url($it->itemable->item->thumbnail_path) }}" alt="">
                                    @endif
                                @endif
                            </div>
                            <div class="item-info">
                                <div class="item-name">{{ $it->name }}</div>
                                <div class="item-variant">{{ $it->variant_name ?? '-' }}</div>
                                <div class="item-sku">{{ $it->sku }}</div>
                            </div>
                            <div style="text-align:center;flex-shrink:0;">
                                <div class="item-qty-badge">{{ $it->quantity }}</div>
                            </div>
                            <div class="item-pricing">
                                <div class="item-price">Rp {{ number_format((float) $it->price, 0, ',', '.') }}</div>
                                <div class="item-subtotal">Rp {{ number_format((float) $it->line_total, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- RIGHT SIDEBAR --}}
        <div class="sidebar-sticky">
            {{-- Timeline --}}
            <div class="sidebar-card">
                <div class="card-title-sm">Order Timeline</div>
                <div class="timeline-modern">
                    @php($hasCurrent = false)
                    @foreach($timeline as $i => $t)
                        @php($isCurrent = !$hasCurrent && !$t['done'] && $i > 0)
                        @php($hasCurrent = $hasCurrent || $isCurrent)
                        <div class="timeline-step">
                            <div class="timeline-indicator">
                                <div class="timeline-dot {{ $t['done'] ? 'done' : ($isCurrent ? 'current' : '') }}"></div>
                                @if(!$loop->last)
                                    <div class="timeline-line {{ $t['done'] ? 'done' : 'pending' }}"></div>
                                @endif
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-label {{ !$t['done'] ? 'pending' : '' }}">{{ $t['label'] }}</div>
                                @if($t['time'])
                                    <div class="timeline-time">{{ $t['time']->format('d M Y, H:i') }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Timeline Kredit (khusus pembelian kredit) --}}
            @if($buyerCreditTimeline)
                <div class="sidebar-card">
                    <div class="card-title-sm">Tahapan Pembelian Kredit</div>
                    <div class="timeline-modern">
                        @foreach($buyerCreditTimeline as $step)
                            <div class="timeline-step">
                                <div class="timeline-indicator">
                                    <div class="timeline-dot {{ $step['done'] ? 'done' : ($step['current'] ? 'current' : '') }}"></div>
                                    @if(!$loop->last)
                                        <div class="timeline-line {{ $step['done'] ? 'done' : 'pending' }}"></div>
                                    @endif
                                </div>
                                <div class="timeline-content">
                                    <div class="timeline-label {{ !$step['done'] ? 'pending' : '' }}">{{ $step['label'] }}</div>
                                    @if($step['time'])
                                        <div class="timeline-time">{{ $step['time']->format('d M Y, H:i') }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            @if($order->isCredit() && $creditTimeline && ! $order->creditApplication?->usesInitialQr())
                <div class="sidebar-card">
                    <div class="card-title-sm">Timeline Kredit</div>
                    @if($order->creditApplication)
                        <div class="muted" style="font-size:12px;margin-bottom:8px;">
                            No. Pengajuan: <span style="font-family:var(--mono);">{{ $order->creditApplication->application_no }}</span>
                            @if($order->creditApplication->leasing_name)
                                <br>Leasing: {{ $order->creditApplication->leasing_name }}
                            @endif
                        </div>
                    @endif
                    <div class="timeline-modern">
                        @php($hasCurrentCredit = false)
                        @foreach($creditTimeline as $i => $t)
                            @php($isCurrentCredit = !$hasCurrentCredit && !$t['done'] && $t['current'])
                            @php($hasCurrentCredit = $hasCurrentCredit || $isCurrentCredit)
                            <div class="timeline-step">
                                <div class="timeline-indicator">
                                    <div class="timeline-dot {{ $t['done'] ? 'done' : ($isCurrentCredit ? 'current' : '') }}"></div>
                                    @if(!$loop->last)
                                        <div class="timeline-line {{ $t['done'] ? 'done' : 'pending' }}"></div>
                                    @endif
                                </div>
                                <div class="timeline-content">
                                    <div class="timeline-label {{ !$t['done'] ? 'pending' : '' }}">{{ $t['label'] }}</div>
                                    <div class="muted" style="font-size:11px;line-height:1.5;">{{ $t['description'] }}</div>
                                    @if($t['time'])
                                        <div class="timeline-time">{{ $t['time']->format('d M Y, H:i') }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($order->creditApplication)
                        <div style="margin-top:10px;padding:8px 10px;background:rgba(59,130,246,0.08);border:1px solid rgba(59,130,246,0.25);border-radius:8px;font-size:12px;display:grid;gap:4px;">
                            <div class="summary-row" style="margin:0;">
                                <span style="color:var(--muted);">DP (customer)</span>
                                <span>
                                    @if($order->creditApplication->dpPayment())
                                        Rp {{ number_format((float) $order->creditApplication->dpPayment()->amount, 0, ',', '.') }} ✓
                                    @elseif($order->creditApplication->dp_amount > 0)
                                        Rp {{ number_format((float) $order->creditApplication->dp_amount, 0, ',', '.') }} — menunggu
                                    @else
                                        Menentukan leasing
                                    @endif
                                </span>
                            </div>
                            <div class="summary-row" style="margin:0;">
                                <span style="color:var(--muted);">Pelunasan (leasing)</span>
                                <span>
                                    @if($order->creditApplication->pelunasanPayment())
                                        Rp {{ number_format((float) $order->creditApplication->pelunasanPayment()->amount, 0, ',', '.') }} ✓
                                    @else
                                        Menunggu leasing
                                    @endif
                                </span>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Payment Summary --}}
            <div class="sidebar-card">
                <div class="card-title-sm">Payment Summary</div>
                <div class="summary-row">
                    <span style="color:var(--muted);">Subtotal</span>
                    <span>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span>
                </div>
                @if($order->hasVehicle() && (float) $order->dp_amount > 0)
                    <div class="summary-row">
                        <span style="color:var(--muted);">DP dibayar</span>
                        <span>Rp {{ number_format((float) $order->dp_amount, 0, ',', '.') }}</span>
                    </div>
                    @if($order->isCredit() && $order->creditApplication?->usesInitialQr())
                        <div class="summary-row">
                            <span style="color:var(--muted);">Kekurangan DP leasing</span>
                            <span>Rp {{ number_format((float) ($order->creditApplication->dp_shortfall_amount ?? 0), 0, ',', '.') }}</span>
                        </div>
                        <div class="summary-row">
                            <span style="color:var(--muted);">Pelunasan oleh leasing</span>
                            <span>Rp {{ number_format((float) ($order->creditApplication->leasing_settlement_amount ?? 0), 0, ',', '.') }}</span>
                        </div>
                    @else
                        <div class="summary-row">
                            <span style="color:var(--muted);">Pelunasan customer</span>
                            <span>Rp {{ number_format((float) $order->remaining_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                @endif
                <div class="summary-row">
                    <span style="color:var(--muted);">Ongkos Kirim</span>
                    @if($order->isDealerPickup())
                        <span style="color:#4ade80;">Gratis</span>
                    @else
                        <span>Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</span>
                    @endif
                </div>
                @if($order->is_indent)
                    <div style="margin-top:6px;padding:8px;background:#fff3cd;border-radius:8px;font-size:12px;color:#856404;display:grid;gap:4px;">
                        <div style="font-weight:600;">Indent Order - DP 50%</div>
                        <div class="summary-row" style="margin:0;">
                            <span>DP (dibayar)</span>
                            <span>Rp {{ number_format((float) $order->dp_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="summary-row" style="margin:0;">
                            <span>Sisa</span>
                            <span>Rp {{ number_format((float) $order->remaining_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endif
                <div class="summary-total">
                    <span>Total harga pesanan</span>
                    <span style="color:var(--accent);">Rp {{ number_format($order->payableOrderTotal(), 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="sidebar-card" style="display:grid;gap:8px;">
                @if($order->isCredit() && $order->status === 'unpaid' && ! $order->creditApplication?->usesInitialQr())
                    <div class="muted" style="font-size:13px;text-align:center;line-height:1.6;">
                        Menunggu pembayaran DP oleh customer
                        @if($order->creditApplication?->dp_amount > 0)
                            (Rp {{ number_format((float) $order->creditApplication->dp_amount, 0, ',', '.') }})
                        @endif
                        — dicatat oleh dealer.
                    </div>
                    <a class="action-btn-secondary" href="{{ route('buyer.category-brand', ['categoryType' => 'sparepart', 'brand' => 'all']) }}">Continue Shopping</a>
                @elseif(! $order->isCredit() && $order->status === 'unpaid' && $order->payment_status === 'pending')
                    <button id="pay-button-sidebar" class="action-btn-primary" type="button">Bayar Sekarang</button>
                    <div class="muted" style="font-size:12px;text-align:center;">QRIS dibuka di pop-up pembayaran.</div>
                    <a class="action-btn-secondary" href="{{ route('buyer.category-brand', ['categoryType' => 'sparepart', 'brand' => 'all']) }}">Continue Shopping</a>
                @elseif($order->status === 'shipped')
                    <form method="post" action="{{ route('buyer.orders.confirmReceived', $order) }}" onsubmit="return confirm('Konfirmasi barang sudah diterima?')">
                        @csrf
                        <button class="action-btn-primary" type="submit">Barang Sudah Diterima</button>
                    </form>
                    <a class="action-btn-secondary" href="{{ route('buyer.category-brand', ['categoryType' => 'sparepart', 'brand' => 'all']) }}">Shop Again</a>
                @elseif(in_array($order->status, ['paid', 'processing']))
                    <a class="action-btn-secondary" href="{{ route('buyer.orders.index') }}">Track Order</a>
                    <a class="action-btn-secondary" href="{{ route('buyer.category-brand', ['categoryType' => 'sparepart', 'brand' => 'all']) }}">Shop Again</a>
                @elseif($order->status === 'completed')
                    <a class="action-btn-primary" href="{{ route('buyer.category-brand', ['categoryType' => 'sparepart', 'brand' => 'all']) }}">Buy Again</a>
                    <a class="action-btn-secondary" href="{{ route('buyer.category-brand', ['categoryType' => 'sparepart', 'brand' => 'all']) }}">Browse More</a>
                @elseif($order->status === 'cancelled')
                    <a class="action-btn-secondary" href="{{ route('buyer.category-brand', ['categoryType' => 'sparepart', 'brand' => 'all']) }}">Browse Parts</a>
                @else
                    <a class="action-btn-secondary" href="{{ route('buyer.orders.index') }}">Back to Orders</a>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('partials.qrcode-loader')

    <script>
        var qrUrl = '{{ route('payment.ocbc.qr', $order) }}';
        var checkStatusUrl = '{{ route('payment.ocbc.status', $order) }}';
        var isPaying = false;
        var pollTimer = null;
        var countTimer = null;
        var countExpired = false;

        function setPayStatus(text) {
            var hint = document.getElementById('qris-hint');
            if (hint) hint.textContent = text;
        }

        function pad(n) {
            return (n < 10 ? '0' : '') + n;
        }

        function resetCountdown() {
            if (countTimer) {
                clearTimeout(countTimer);
                countTimer = null;
            }
            countExpired = false;
            var box = document.getElementById('qris-countdown');
            if (box) {
                box.style.display = 'none';
                box.style.color = '';
                box.style.borderColor = '';
            }
        }

        function startCountdown(expiresAt) {
            resetCountdown();

            var parsed = expiresAt ? Date.parse(expiresAt) : NaN;
            // Fallback 3 menit kalau server tidak mengirim expiry.
            var deadline = isNaN(parsed) ? Date.now() + 180000 : parsed;
            var box = document.getElementById('qris-countdown');
            var valueEl = document.getElementById('qris-countdown-value');
            if (box) box.style.display = 'block';

            function tick() {
                var left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
                if (valueEl) valueEl.textContent = pad(Math.floor(left / 60)) + ':' + pad(left % 60);

                if (left <= 0) {
                    countExpired = true;
                    stopPolling();
                    if (box) {
                        box.style.color = '#ef4444';
                        box.style.borderColor = 'rgba(239,68,68,0.4)';
                    }
                    setPayStatus('QR Code Kadaluarsa / Expired. Pembayaran tidak dapat diproses lagi.');
                    return;
                }

                countTimer = window.setTimeout(tick, 1000);
            }

            tick();
        }

        function openQrModal() {
            var modal = document.getElementById('qris-modal');
            if (!modal) return;
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            var hint = document.getElementById('reopen-hint');
            if (hint) hint.style.display = 'none';
        }

        function closeQrModal() {
            var modal = document.getElementById('qris-modal');
            if (!modal) return;
            modal.style.display = 'none';
            document.body.style.overflow = '';
            var hint = document.getElementById('reopen-hint');
            if (hint) hint.style.display = 'block';
        }

        function getQr(callback) {
            fetch(qrUrl)
                .then(function(r) {
                    if (r.status === 429) {
                        return { error: 'Terlalu banyak permintaan. Tunggu sebentar lalu klik "Bayar Sekarang" lagi.' };
                    }
                    return r.json().catch(function() {
                        return { error: 'Respons server tidak dikenali. Muat ulang halaman lalu coba lagi.' };
                    });
                })
                .then(function(data) {
                    if (data && data.success && data.qr_content) {
                        callback(null, data.qr_content, data.expires_at);
                    } else {
                        callback((data && data.error) || 'Gagal membuat QR pembayaran.');
                    }
                })
                .catch(function(err) {
                    callback('Gagal terhubung ke server. Silakan coba lagi.');
                });
        }

        function startPolling(maxAttempts) {
            maxAttempts = maxAttempts || 30;
            var attempts = 0;

            function poll() {
                if (countExpired) return;
                attempts++;
                setPayStatus('Memeriksa status pembayaran... (' + attempts + '/' + maxAttempts + ')');

                fetch(checkStatusUrl)
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (countExpired) return;
                        if (data.paid || data.status === 'paid') {
                            stopPolling();
                            setPayStatus('Pembayaran berhasil! Memuat halaman...');
                            setTimeout(function() { window.location.reload(); }, 1000);
                        } else if (data.status === 'failed' || data.status === 'expired') {
                            stopPolling();
                            setPayStatus('Pembayaran ' + (data.status === 'expired' ? 'kadaluwarsa' : 'gagal') + '.');
                            setTimeout(function() { window.location.reload(); }, 2000);
                        } else if (attempts >= maxAttempts) {
                            stopPolling();
                            setPayStatus('Status pembayaran belum terkonfirmasi. Silakan refresh halaman secara manual.');
                            resetPayButtons();
                        } else {
                            pollTimer = setTimeout(poll, 3000);
                        }
                    })
                    .catch(function() {
                        if (countExpired) return;
                        if (attempts < maxAttempts) {
                            pollTimer = setTimeout(poll, 5000);
                        } else {
                            stopPolling();
                            resetPayButtons();
                        }
                    });
            }

            poll();
        }

        function stopPolling() {
            if (pollTimer) {
                clearTimeout(pollTimer);
                pollTimer = null;
            }
        }

        function resetPayButtons() {
            isPaying = false;
            var allPayBtns = document.querySelectorAll('#pay-button, #pay-button-sidebar');
            allPayBtns.forEach(function(b) {
                b.disabled = false;
                b.textContent = 'Bayar Sekarang';
            });
        }

        function showQrError(message, qrArea) {
            var qrCode = document.getElementById('qris-code');
            if (qrCode) qrCode.innerHTML = '<span style="color:#ef4444;font-size:12px;">' + message + '</span>';
            if (qrArea) qrArea.style.display = 'block';
            setPayStatus(message);
            resetPayButtons();
        }

        function downloadQr() {
            var box = document.getElementById('qris-code');
            if (!box) return;
            var canvas = box.querySelector('canvas');
            var img = box.querySelector('img');
            var url = null;
            if (canvas && canvas.toDataURL) {
                url = canvas.toDataURL('image/png');
            } else if (img && img.src) {
                url = img.src;
            }
            if (!url) return;
            var a = document.createElement('a');
            a.href = url;
            a.download = 'qris-{{ $order->order_no }}.png';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }

        function payWithOcbc() {
            if (isPaying) return;
            isPaying = true;
            resetCountdown();

            var allPayBtns = document.querySelectorAll('#pay-button, #pay-button-sidebar');
            allPayBtns.forEach(function(b) {
                b.disabled = true;
                b.textContent = 'Memproses...';
            });

            openQrModal();

            var qrArea = document.getElementById('qris-payment');
            var qrCode = document.getElementById('qris-code');
            var downloadBtn = document.getElementById('qris-download');
            if (qrArea) qrArea.style.display = 'block';
            if (qrCode) qrCode.innerHTML = '';
            if (downloadBtn) downloadBtn.style.display = 'none';
            setPayStatus('Membuat QR pembayaran...');

            getQr(function(error, qrContent, expiresAt) {
                if (error) {
                    if (qrArea) qrArea.style.display = 'none';
                    resetPayButtons();
                    alert(error);
                    closeQrModal();
                    return;
                }

                window.qrCodeReady(function() {
                    if (!qrCode || typeof QRCode === 'undefined') {
                        showQrError('QR gagal dimuat. Muat ulang halaman lalu coba lagi.', qrArea);
                        return;
                    }

                    try {
                        new QRCode(qrCode, {
                            text: qrContent,
                            width: 240,
                            height: 240,
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    } catch (e) {
                        showQrError('QR gagal dimuat. Muat ulang halaman lalu coba lagi.', qrArea);
                        return;
                    }

                    if (downloadBtn) downloadBtn.style.display = '';
                    setPayStatus('Scan QRIS untuk membayar.');
                    var modalPanel = document.querySelector('#qris-modal .panel');
                    if (modalPanel && modalPanel.scrollIntoView) {
                        modalPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    resetPayButtons();
                    startCountdown(expiresAt);
                    startPolling(60);
                });
            });
        }

        var payBtn = document.getElementById('pay-button');
        var payBtnSidebar = document.getElementById('pay-button-sidebar');
        if (payBtn) payBtn.addEventListener('click', function() { payWithOcbc(); });
        if (payBtnSidebar) payBtnSidebar.addEventListener('click', function() { payWithOcbc(); });

        var closeX = document.getElementById('qris-close-x');
        var closeBtn = document.getElementById('qris-close-btn');
        if (closeX) closeX.addEventListener('click', closeQrModal);
        if (closeBtn) closeBtn.addEventListener('click', closeQrModal);
        var qrModal = document.getElementById('qris-modal');
        if (qrModal) qrModal.addEventListener('click', function(e) {
            if (e.target === qrModal) closeQrModal();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && qrModal && qrModal.style.display === 'flex') closeQrModal();
        });
        var downloadQrBtn = document.getElementById('qris-download');
        if (downloadQrBtn) downloadQrBtn.addEventListener('click', downloadQr);
     </script>
 @endpush
