<?php

namespace App\Services;

class DeliveryService
{
    public function __construct(
        protected StoreService $storeService,
    ) {}

    public function distanceKm(float $lat, float $lng): float
    {
        $settings = $this->storeService->settings();

        return $this->haversineDistance(
            (float) $settings->store_lat,
            (float) $settings->store_lng,
            $lat,
            $lng
        );
    }

    /**
     * One flat delivery price for the whole city (within the delivery radius),
     * free above the configured threshold.
     */
    public function deliveryPrice(float $subtotal): float
    {
        $settings = $this->storeService->settings();

        if ($settings->free_delivery_over && $subtotal >= (float) $settings->free_delivery_over) {
            return 0.0;
        }

        return (float) $settings->delivery_inside_price;
    }

    public function isDeliverable(float $lat, float $lng): bool
    {
        $settings = $this->storeService->settings();
        $maxRadius = $settings->delivery_radius_km;

        if ($maxRadius === null || (float) $maxRadius <= 0) {
            return true;
        }

        return $this->distanceKm($lat, $lng) <= (float) $maxRadius;
    }

    protected function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371;

        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 2);
    }
}
