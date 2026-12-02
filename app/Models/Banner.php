<?php

namespace App\Models;

use App\Enums\BannerPosition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use HasFactory;

    public const PROMOTION_COMBO_GIFT = 'combo_gift';

    /**
     * @return array<string, string>
     */
    public static function linkablePromotions(): array
    {
        return [
            self::PROMOTION_COMBO_GIFT => (string) config('promotions.combo_gift.label', 'Комбо меню'),
        ];
    }

    protected $fillable = [
        'title',
        'subtitle',
        'image',
        'mobile_image',
        'image_only',
        'button_text',
        'button_url',
        'position',
        'is_active',
        'is_highlighted',
        'linked_promotion',
        'sort_order',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'position' => BannerPosition::class,
            'image_only' => 'boolean',
            'is_active' => 'boolean',
            'is_highlighted' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->where(function ($q) {
                $q->whereNull('linked_promotion')
                    ->orWhereIn('linked_promotion', static::runningPromotions());
            });
    }

    /**
     * Promotions whose linked banners may be shown right now.
     *
     * @return array<int, string>
     */
    public static function runningPromotions(): array
    {
        return StoreSetting::current()->isComboPromotionRunning()
            ? [self::PROMOTION_COMBO_GIFT]
            : [];
    }

    public function isLinkedPromotionRunning(): bool
    {
        return $this->linked_promotion === null
            || in_array($this->linked_promotion, static::runningPromotions(), true);
    }
}
