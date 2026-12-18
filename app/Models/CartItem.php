<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['cart_id', 'part_variant_id', 'itemable_type', 'itemable_id', 'quantity', 'price_snapshot', 'product_name', 'variant_name', 'image_path'])]
class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id', 'part_variant_id',
        'itemable_type', 'itemable_id',
        'quantity', 'indent_quantity', 'price_snapshot',
        'product_name', 'variant_name', 'image_path',
    ];

    protected function casts(): array
    {
        return [
            'price_snapshot' => 'decimal:2',
        ];
    }

    public function refreshPromotionPrice(): void
    {
        if ($this->itemable_type === ItemColor::class && $this->itemable?->item) {
            $item = $this->itemable->item;
            $this->price_snapshot = ProductPromotion::priceFor('item', $item->id, (float) $item->price, (float) $this->price_snapshot);
        } elseif ($this->itemable_type === PartVariant::class && $this->itemable?->part) {
            $variant = $this->itemable;
            $this->price_snapshot = ProductPromotion::priceFor('part', $variant->part_id, (float) $variant->price, (float) $this->price_snapshot);
        }
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /** @deprecated gunakan itemable() */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(PartVariant::class, 'part_variant_id');
    }

    public function itemable(): MorphTo
    {
        return $this->morphTo();
    }
}
