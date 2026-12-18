<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductPromotion extends Model
{
    protected $fillable = ['product_type', 'product_id', 'discount_type', 'discount_value', 'starts_on', 'ends_on', 'is_active'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_active' => 'boolean'];
    }

    public static function priceFor(string $type, int $id, float $price, ?float $fallback = null): float
    {
        $today = now('Asia/Jakarta')->toDateString();
        $key = 'active_product_promotions_'.$today;
        $attributes = request()->attributes;
        if (! $attributes->has($key)) {
            $attributes->set($key, static::query()->where('is_active', true)
                ->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today)
                ->get()->groupBy(fn ($promo) => $promo->product_type.'.'.$promo->product_id));
        }
        $promotions = $attributes->get($key)->get($type.'.'.$id, []);

        $prices = [];
        foreach ($promotions as $promotion) {
            $discount = $promotion->discount_type === 'percent'
                ? $price * (float) $promotion->discount_value / 100
                : (float) $promotion->discount_value;
            $prices[] = max(0, $price - $discount);
        }

        return empty($prices) ? ($fallback ?? $price) : round(min($prices));
    }
}
