<?php

namespace App\Services;

class CurrencyConverter
{
    /**
     * Convert a stored USD price into the currently configured checkout currency.
     */
    public static function fromUsd(float $amount): float
    {
        $currency = strtoupper((string) config('services.paystack.currency', 'NGN'));

        if ($currency !== 'NGN') {
            return round($amount, 2);
        }

        $rate = (float) config('services.paystack.ngn_per_usd', 1398.59);

        return round($amount * max($rate, 0), 2);
    }
}
