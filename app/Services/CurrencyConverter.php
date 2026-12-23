<?php

namespace App\Services;

class CurrencyConverter
{
    public static function toNgn(float $usd): float
    {
        $rate = (float) config('services.paystack.ngn_per_usd', 1398.59);

        return round($usd * max($rate, 0), 2);
    }
}
