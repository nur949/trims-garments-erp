<?php

namespace App\Support;

/**
 * "Taka One Lakh Twenty Thousand Five Hundred and Poisha Fifty Only" for
 * BDT (lakh and crore), "US Dollars One Thousand Two Hundred and Cents Ten
 * Only" for other currencies (thousand and million).
 */
class AmountInWords
{
    protected const ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];

    protected const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    protected const NAMES = ['BDT' => ['Taka', 'Poisha'], 'USD' => ['US Dollars', 'Cents'], 'EUR' => ['Euros', 'Cents'], 'GBP' => ['Pounds', 'Pence']];

    public static function make(float $amount, string $currency = 'BDT'): string
    {
        $amount = round(abs($amount), 2);
        $whole = (int) floor($amount);
        $fraction = (int) round(($amount - $whole) * 100);
        [$major, $minor] = self::NAMES[$currency] ?? [$currency, 'Cents'];

        $words = $currency === 'BDT' ? self::southAsian($whole) : self::western($whole);
        $text = $major.' '.($words ?: 'Zero');
        if ($fraction > 0) {
            $text .= ' and '.$minor.' '.self::belowThousand($fraction);
        }

        return $text.' Only';
    }

    protected static function southAsian(int $n): string
    {
        $parts = [];
        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand']] as [$size, $name]) {
            if ($n >= $size) {
                $count = intdiv($n, $size);
                $parts[] = ($size === 10000000 ? self::southAsian($count) : self::belowThousand($count)).' '.$name;
                $n %= $size;
            }
        }
        if ($n > 0) {
            $parts[] = self::belowThousand($n);
        }

        return implode(' ', $parts);
    }

    protected static function western(int $n): string
    {
        $parts = [];
        foreach ([[1000000000, 'Billion'], [1000000, 'Million'], [1000, 'Thousand']] as [$size, $name]) {
            if ($n >= $size) {
                $parts[] = self::belowThousand(intdiv($n, $size)).' '.$name;
                $n %= $size;
            }
        }
        if ($n > 0) {
            $parts[] = self::belowThousand($n);
        }

        return implode(' ', $parts);
    }

    protected static function belowThousand(int $n): string
    {
        $out = [];
        if ($n >= 100) {
            $out[] = self::ONES[intdiv($n, 100)].' Hundred';
            $n %= 100;
        }
        if ($n >= 20) {
            $out[] = trim(self::TENS[intdiv($n, 10)].' '.self::ONES[$n % 10]);
        } elseif ($n > 0) {
            $out[] = self::ONES[$n];
        }

        return implode(' ', $out);
    }
}
