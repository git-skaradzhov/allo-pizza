@php
    $settings = app(\App\Services\StoreService::class)->settings();
@endphp

@if ($settings->isComboPromotionRunning())
    <a href="{{ config('promotions.combo_gift.page_url') }}"
       {{ $attributes->merge(['class' => 'flex items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 transition hover:bg-amber-100']) }}>
        <span>
            🎁 <strong>{{ $settings->comboPromotionLabel() }}:</strong>
            при {{ (int) config('promotions.combo_gift.min_quantity', 2) }} пици по {{ (int) config('promotions.combo_gift.eligible_diameter', 30) }} см получавате {{ $settings->comboPromotionGift() }} подарък
        </span>
        <span class="shrink-0 font-semibold underline">Условия</span>
    </a>
@endif
