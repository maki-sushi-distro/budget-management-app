<?php

namespace App\Domain;

use InvalidArgumentException;

final class Money
{
    public static function parse(string $decimal): int
    {
        if (preg_match('/^(0|[1-9]\d{0,9})\.(\d{2})$/D', $decimal, $matches) !== 1) {
            throw new InvalidArgumentException('Money must be a canonical non-negative decimal string.');
        }

        return ((int) $matches[1] * 100) + (int) $matches[2];
    }

    public static function format(int $centavos): string
    {
        $sign = $centavos < 0 ? '-' : '';
        $absolute = abs($centavos);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
