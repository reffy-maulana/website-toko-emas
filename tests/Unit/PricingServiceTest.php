<?php

namespace Tests\Unit;

use App\Services\PricingService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PricingServiceTest extends TestCase
{
    public function test_fixed_price_is_returned_without_recalculation(): void
    {
        $this->assertSame(1_250_000, (new PricingService)->fixedPrice(1_250_000));
    }

    public function test_weight_based_price_uses_integer_arithmetic_and_rounds_half_up(): void
    {
        $service = new PricingService;

        $this->assertSame(1_500_801, $service->weightBasedPrice('1.234', 1_200_001, 20_000));
        $this->assertSame(1, $service->weightBasedPrice('0.001', 500));
    }

    public function test_total_selling_price_override_replaces_the_calculated_total(): void
    {
        $this->assertSame(
            1_499_000,
            (new PricingService)->weightBasedPrice('1.234', 1_200_001, 20_000, 1_499_000),
        );
    }

    public function test_negative_prices_and_invalid_weight_are_rejected(): void
    {
        $service = new PricingService;

        try {
            $service->fixedPrice(-1);
            $this->fail('Expected a negative fixed price to be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $this->expectException(InvalidArgumentException::class);
        $service->weightBasedPrice('1.2345', 1_200_000);
    }
}
