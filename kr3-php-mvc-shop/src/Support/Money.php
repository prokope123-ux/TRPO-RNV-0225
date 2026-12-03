<?php
declare(strict_types=1);

namespace Shop\Support;

/** Форматирование денежных сумм: 1050 -> «1 050 ₽». */
final class Money
{
    public static function format(int|float $amount): string
    {
        $decimals = floor((float) $amount) === (float) $amount ? 0 : 2;

        return number_format($amount, $decimals, ',', "\u{00A0}") . "\u{00A0}₽";
    }
}
