<?php

namespace App\Services;

use InvalidArgumentException;

class PricingService
{
    public function fixedPrice(int $fixedSellingPrice): int
    {
        if ($fixedSellingPrice < 0) {
            throw new InvalidArgumentException('Selling price cannot be negative.');
        }

        return $fixedSellingPrice;
    }

    public function weightBasedPrice(
        string $weightGrams,
        int $goldPricePerGram,
        int $makingFee = 0,
        ?int $totalSellingPriceOverride = null,
    ): int {
        if ($makingFee < 0) {
            throw new InvalidArgumentException('Making fee cannot be negative.');
        }

        $weightInMilliGrams = $this->toMilliGrams($weightGrams);

        if ($weightInMilliGrams <= 0) {
            throw new InvalidArgumentException('Weight must be greater than zero.');
        }

        if ($totalSellingPriceOverride !== null) {
            if ($totalSellingPriceOverride < 0) {
                throw new InvalidArgumentException('Selling price override cannot be negative.');
            }

            return $totalSellingPriceOverride;
        }

        if ($goldPricePerGram <= 0) {
            throw new InvalidArgumentException('Gold price per gram must be greater than zero.');
        }

        if ($weightInMilliGrams > intdiv(PHP_INT_MAX - 500, $goldPricePerGram)) {
            throw new InvalidArgumentException('The calculated selling price exceeds the supported range.');
        }

        $goldValueInMilliRupiah = $weightInMilliGrams * $goldPricePerGram;
        $goldValueInRupiah = intdiv($goldValueInMilliRupiah + 500, 1000);

        if ($goldValueInRupiah > PHP_INT_MAX - $makingFee) {
            throw new InvalidArgumentException('The calculated selling price exceeds the supported range.');
        }

        return $goldValueInRupiah + $makingFee;
    }

    private function toMilliGrams(string $weightGrams): int
    {
        if (! preg_match('/^(?:0|[1-9]\d{0,6})(?:\.\d{1,3})?$/D', $weightGrams)) {
            throw new InvalidArgumentException('Weight must use up to three decimal places.');
        }

        [$wholeGrams, $fractionalGrams] = array_pad(explode('.', $weightGrams, 2), 2, '');

        return ((int) $wholeGrams * 1000) + (int) str_pad($fractionalGrams, 3, '0');
    }
}
