@props(['combo', 'compact' => false])

@php
    /** @var \App\Support\ComboGiftPromotionResult $combo */
    $label = config('promotions.combo_gift.label', 'Комбо меню');
    $minQuantity = (int) config('promotions.combo_gift.min_quantity', 2);
    $diameter = (int) config('promotions.combo_gift.eligible_diameter', 30);
@endphp

@if ($combo->enabled)
    <div {{ $attributes->merge(['class' => ($compact ? 'rounded-xl px-3 py-2' : 'rounded-2xl px-4 py-3').' border border-amber-200 bg-amber-50 text-sm text-amber-900']) }}>
        @if ($combo->isActive())
            <p class="font-semibold">🎁 {{ $label }}: получавате подарък <strong>{{ $combo->gift }}</strong></p>
        @elseif ($combo->blockedBy === 'bundle')
            <p>🎁 {{ $label }} не се комбинира с 4+1 промоцията — прилага се 4+1.</p>
        @elseif ($combo->blockedBy === 'promo')
            <p>🎁 Подаръкът от {{ $label }} не се комбинира с промо код. Премахнете кода, ако предпочитате {{ $combo->gift }}.</p>
        @elseif ($combo->eligibleQuantity > 0)
            <p class="font-semibold">
                🎁 {{ $label }}: добавете още <strong>{{ $combo->remainingUntilGift }}</strong>
                {{ $combo->remainingUntilGift === 1 ? 'пица' : 'пици' }} {{ $diameter }} см и получавате {{ $combo->gift }} подарък
            </p>
        @else
            <p>
                🎁 {{ $label }}: при {{ $minQuantity }} пици по {{ $diameter }} см — <strong>{{ $combo->gift }} подарък</strong>.
                <a href="{{ config('promotions.combo_gift.page_url') }}" class="underline hover:no-underline">Условия</a>
            </p>
        @endif
    </div>
@endif
