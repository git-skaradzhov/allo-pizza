@props(['order'])

@if ($order->promo_gift)
    <div {{ $attributes->merge(['class' => 'flex justify-between gap-4 text-amber-800']) }}>
        <span>🎁 Подарък ({{ config('promotions.combo_gift.label', 'Комбо меню') }}): <strong>{{ $order->promo_gift }}</strong></span>
        <span class="shrink-0 font-semibold">безплатно</span>
    </div>
@endif
