<?php

namespace App\Support;

class Money
{
    public static function format(string|int|float $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }

    public static function normalize(string|int|float $amount): string
    {
        if (function_exists('bcadd')) {
            return bcadd(self::asDecimalString($amount), '0', 2);
        }

        return self::fromCents(self::toCents($amount));
    }

    public static function add(string|int|float $a, string|int|float $b): string
    {
        if (function_exists('bcadd')) {
            return bcadd(self::asDecimalString($a), self::asDecimalString($b), 2);
        }

        return self::fromCents(self::toCents($a) + self::toCents($b));
    }

    public static function sub(string|int|float $a, string|int|float $b): string
    {
        if (function_exists('bcsub')) {
            return bcsub(self::asDecimalString($a), self::asDecimalString($b), 2);
        }

        return self::fromCents(self::toCents($a) - self::toCents($b));
    }

    public static function compare(string|int|float $a, string|int|float $b): int
    {
        if (function_exists('bccomp')) {
            return bccomp(self::asDecimalString($a), self::asDecimalString($b), 2);
        }

        return self::toCents($a) <=> self::toCents($b);
    }

    /**
     * Compute a percentage of an amount truncated to 2 decimal places,
     * matching `bcmul($amount, bcdiv($percentage, '100', 4), 2)`.
     */
    public static function percent(string|int|float $amount, string|int|float $percentage): string
    {
        if (function_exists('bcmul') && function_exists('bcdiv')) {
            return bcmul(self::asDecimalString($amount), bcdiv(self::asDecimalString($percentage), '100', 4), 2);
        }

        $cents = self::toCents($amount);
        $basisPoints = self::toCents($percentage);

        return self::fromCents(intdiv($cents * $basisPoints, 10000));
    }

    /**
     * @param  iterable<int, string|int|float>  $values
     */
    public static function sum(iterable $values): string
    {
        $total = '0.00';
        foreach ($values as $value) {
            $total = self::add($total, $value);
        }

        return $total;
    }

    private static function asDecimalString(string|int|float $amount): string
    {
        if (is_int($amount)) {
            return (string) $amount;
        }

        if (is_float($amount)) {
            return number_format($amount, 2, '.', '');
        }

        $trimmed = trim($amount);

        return $trimmed === '' ? '0' : $trimmed;
    }

    private static function toCents(string|int|float $amount): int
    {
        $raw = self::asDecimalString($amount);
        $negative = str_starts_with($raw, '-');
        if ($negative || str_starts_with($raw, '+')) {
            $raw = substr($raw, 1);
        }

        $parts = explode('.', $raw, 2);
        $wholeStr = preg_replace('/\D/', '', $parts[0] ?? '') ?: '0';
        $fracStr = preg_replace('/\D/', '', $parts[1] ?? '');
        $fracTwo = substr(str_pad($fracStr, 2, '0'), 0, 2);

        $cents = ((int) $wholeStr * 100) + (int) $fracTwo;

        return $negative ? -$cents : $cents;
    }

    private static function fromCents(int $cents): string
    {
        $negative = $cents < 0;
        $abs = abs($cents);
        $whole = intdiv($abs, 100);
        $frac = $abs % 100;

        return ($negative && $abs > 0 ? '-' : '').$whole.'.'.str_pad((string) $frac, 2, '0', STR_PAD_LEFT);
    }
}
