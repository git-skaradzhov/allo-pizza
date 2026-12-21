<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Пица на деня": one discounted pizza per day, valid for whole pizzas ordered
 * in the restaurant or by phone. Shown as the first promo card on the home page.
 */
class DailyPizza extends Model
{
    protected $fillable = [
        'date',
        'product_id',
        'discount_percent',
        'image',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'discount_percent' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public static function forToday(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->whereDate('date', today())
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->with('product')
            ->first();
    }

    public function discountLabel(): string
    {
        return '-'.$this->discount_percent.'%';
    }

    /** e.g. "21 дек, понеделник" */
    public function shortDateLabel(): string
    {
        return $this->date->locale('bg')->translatedFormat('j M, l');
    }

    /** e.g. "Пица на деня за 21 декември, понеделник - Реджина с -30%." */
    public function headline(): string
    {
        return sprintf(
            'Пица на деня за %s - %s с %s.',
            $this->date->locale('bg')->translatedFormat('j F, l'),
            $this->product->name,
            $this->discountLabel(),
        );
    }

    public function terms(): string
    {
        return 'Промоцията важи през целия работен ден и се отнася за цели пици, поръчани на място или по телефон. '
            .'Промоцията не се комбинира с други наши промоции.';
    }

    /** Uploaded board photo (kept as-is so GIFs stay animated), else the pizza photo. */
    public function imageUrl(): ?string
    {
        return public_media_url($this->image ?: $this->product->image);
    }

    public function hasCustomImage(): bool
    {
        return filled($this->image);
    }
}
