<?php

namespace App\Engineering;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

final class BudgetAmounts
{
    public const QUANTITY = 'regex:/^(?:0|[1-9][0-9]{0,15})(?:\.[0-9]{1,4})?$/D';

    public const UNIT_PRICE = 'regex:/^(?:0|[1-9][0-9]{0,17})(?:\.[0-9]{1,2})?$/D';

    public static function subtotal(string $quantity, string $price): string
    {
        $units = BigDecimal::of($quantity);
        if (! $units->isPositive()) {
            throw ValidationException::withMessages(['quantity' => 'Kuantitas harus lebih besar dari nol.']);
        }

        $amount = $units->multipliedBy($price)->toScale(2, RoundingMode::HalfUp);
        if ($amount->isGreaterThan('999999999999999999.99')) {
            throw ValidationException::withMessages(['unit_price' => 'Subtotal melampaui kapasitas nilai RAB.']);
        }

        return (string) $amount;
    }

    public static function value(mixed $amount, int $scale = 2): string
    {
        return (string) BigDecimal::of((string) ($amount ?? '0'))->toScale($scale, RoundingMode::HalfUp);
    }
}
