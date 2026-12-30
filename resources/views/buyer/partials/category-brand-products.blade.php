@forelse ($items as $item)
    @php
        $totalStock = $item->colors->sum('stock');
    @endphp
    <div class="card motor-card" style="position:relative">
        <a class="card-media-link" href="{{ route('buyer.motors.show', ['categoryType' => $item->type->slug, 'slug' => $item->slug]) }}" style="display:block;text-decoration:none;">
            <div class="card-media" style="background-image:url('{{ $item->thumbnail_path ? image_url($item->thumbnail_path) : '' }}');background-size:cover;background-position:center;height:220px;"></div>
        </a>
        <div class="card-body">
            @if($item->brand)
                <div class="card-meta">{{ $item->brand->name }}</div>
            @endif
            <a href="{{ route('buyer.motors.show', ['categoryType' => $item->type->slug, 'slug' => $item->slug]) }}" style="text-decoration:none;color:inherit;">
                <div class="card-title">{{ $item->name }}</div>
            </a>
            @if($item->price)
                @include('buyer.partials.motor-card-price')
            @endif

            @if(strtolower($type->slug) === 'sparepart' && $item->compatibleMotors && $item->compatibleMotors->isNotEmpty())
                <div style="margin-top:6px;display:flex;flex-wrap:wrap;gap:4px;align-items:center;">
                    <span style="font-size:10.5px;color:var(--muted);font-weight:600;">Cocok untuk:</span>
                    @foreach($item->compatibleMotors->take(3) as $m)
                        <span style="font-size:10px;padding:2px 6px;border-radius:4px;background:rgba(37,99,235,0.08);color:#2563eb;border:1px solid rgba(37,99,235,0.2);white-space:nowrap;">
                            {{ $m->name }}
                        </span>
                    @endforeach
                    @if($item->compatibleMotors->count() > 3)
                        <span style="font-size:9.5px;color:var(--muted);font-weight:500;">+{{ $item->compatibleMotors->count() - 3 }} lainnya</span>
                    @endif
                </div>
            @endif

            @if($item->stock_status === 'indent')
                <span class="stock-badge indent">Indent</span>
            @elseif($item->stock_status === 'ready')
                <span class="stock-badge ready">Ready Stock</span>
                @if($totalStock > 0)
                    <span class="stock-badge ready">({{ $totalStock }} unit)</span>
                @else
                    <span class="stock-badge" style="background: rgba(239, 68, 68, 0.1); color: #ef4444;">(Indent)</span>
                @endif
                <span class="stock-badge otr">OTR SURABAYA</span>
            @endif
        </div>
        <div class="card-actions">
            <a href="{{ route('buyer.motors.show', ['categoryType' => $item->type->slug, 'slug' => $item->slug]) }}" class="card-action-btn primary">Lihat {{ $type->name }}</a>
            @if(in_array(strtolower($type->slug), ['motor', 'mobil', 'atv'], true))
                <a href="{{ route('buyer.motors.show', ['categoryType' => $item->type->slug, 'slug' => $item->slug, 'tab' => 'parts']) }}" class="card-action-btn">Sparepart</a>
            @endif
        </div>
    </div>
@empty
    <div class="empty-state">Belum ada {{ $type->name }} tersedia {{ $brandModel ? 'untuk brand ini' : '' }}.</div>
@endforelse
