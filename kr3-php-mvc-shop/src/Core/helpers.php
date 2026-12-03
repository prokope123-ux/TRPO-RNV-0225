<?php
declare(strict_types=1);

/** Экранирование строки для вывода в HTML. Используется во всех представлениях. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
