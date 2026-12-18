<?php

namespace Tests\Feature;

use App\Models\ProductPromotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProductPromotionTest extends TestCase
{
    use RefreshDatabase;

    public function test_promotion_applies_only_to_selected_product_and_dates(): void
    {
        Carbon::setTestNow('2026-12-17 12:00:00 Asia/Jakarta');
        ProductPromotion::create([
            'product_type' => 'item', 'product_id' => 25,
            'discount_type' => 'percent', 'discount_value' => 10,
            'starts_on' => '2026-12-17', 'ends_on' => '2026-12-18', 'is_active' => true,
        ]);
        $this->assertSame(900.0, ProductPromotion::priceFor('item', 25, 1000));
        $this->assertSame(1000.0, ProductPromotion::priceFor('item', 26, 1000));
        $item = (new \App\Models\Item)->forceFill(['id' => 25, 'price' => 1000]);
        $color = (new \App\Models\ItemColor)->setRelation('item', $item);
        $line = (new \App\Models\CartItem(['itemable_type' => $color::class, 'price_snapshot' => 950]))->setRelation('itemable', $color);
        $original = clone $line;
        Carbon::setTestNow('2026-12-18 23:59:59 Asia/Jakarta');
        $line->refreshPromotionPrice();
        $this->assertEquals(900, $line->price_snapshot);
        Carbon::setTestNow('2026-12-19 00:00:00 Asia/Jakarta');
        $this->assertSame(1000.0, ProductPromotion::priceFor('item', 25, 1000));
        $original->refreshPromotionPrice();
        $this->assertEquals(950, $original->price_snapshot);
        Carbon::setTestNow();
    }
}
