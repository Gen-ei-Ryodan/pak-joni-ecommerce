@php
    $normal = (float) $item->price;
    $price = \App\Models\ProductPromotion::priceFor('item', $item->id, $normal);
@endphp
@if($price < $normal)
    <span style="position:absolute;top:12px;left:12px;z-index:2;pointer-events:none;background:#c81032;color:white;font:800 11px/1.3 var(--font,sans-serif);letter-spacing:.06em;padding:6px 10px;border-radius:6px">HOT PROMO</span>
    <div class="price" style="display:flex;align-items:baseline;gap:4px 10px;flex-wrap:wrap">
        <del style="font-size:13px;font-weight:500;white-space:nowrap">Rp {{ number_format($normal, 0, ',', '.') }}</del>
        <strong style="color:#dc1743;font-size:17px;white-space:nowrap">Rp {{ number_format($price, 0, ',', '.') }}</strong>
    </div>
@else
    <div class="price">Rp {{ number_format($normal, 0, ',', '.') }}</div>
@endif
