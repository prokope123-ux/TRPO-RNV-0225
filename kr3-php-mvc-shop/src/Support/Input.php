<?php
declare(strict_types=1);

namespace Shop\Support;

/** Разбор пользовательских значений (query, поля формы, части пути). Единое место вместо повторяющихся filter_var. */
final class Input
{
    /**
     * Положительное целое: 1, 25, «7». Строки со знаком, пробелами, ведущими нулями, дробные и слишком длинные
     * («+5», « 5», «007», «1.5», «9999999999999») считаются некорректными.
     */
    public static function positiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 1 ? $value : null;
        }

        return is_string($value) && preg_match('/^[1-9][0-9]{0,8}$/', $value) === 1 ? (int) $value : null;
    }
}
