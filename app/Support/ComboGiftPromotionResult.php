<?php

namespace App\Support;

readonly class ComboGiftPromotionResult
{
    public function __construct(
        public bool $enabled = false,
        public int $eligibleQuantity = 0,
        public int $remainingUntilGift = 0,
        public ?string $gift = null,
        public bool $qualifies = false,
        public ?string $blockedBy = null,
    ) {}

    /**
     * The cart meets the condition and no other offer cancels the gift.
     */
    public function isActive(): bool
    {
        return $this->qualifies && $this->blockedBy === null;
    }

    public function isBlocked(): bool
    {
        return $this->qualifies && $this->blockedBy !== null;
    }

    public function awardedGift(): ?string
    {
        return $this->isActive() ? $this->gift : null;
    }

    public function withBlockedBy(?string $reason): self
    {
        return new self(
            enabled: $this->enabled,
            eligibleQuantity: $this->eligibleQuantity,
            remainingUntilGift: $this->remainingUntilGift,
            gift: $this->gift,
            qualifies: $this->qualifies,
            blockedBy: $this->qualifies ? $reason : null,
        );
    }
}
