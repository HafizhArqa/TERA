<?php

namespace App\Helpers;

class CurrencyHelper
{
    /**
     * Memformat nominal Rupiah secara ringkas dan akurat dalam bahasa Indonesia:
     * - < 1 Juta          -> Rp 750.000 / Rp 0
     * - 1 Jt – 999,99 Jt  -> Rp 150 Jt / Rp 45,5 Jt
     * - >= 1 Miliar       -> Rp 1,8 Miliar / Rp 3,5 Miliar
     * - >= 1 Triliun      -> Rp 1,25 Triliun
     */
    public static function formatRingkas(int|float|string|null $nominal, bool $withPrefix = true): string
    {
        $val = is_numeric($nominal) ? (float) $nominal : 0.0;
        $abs = abs($val);
        $sign = $val < 0 ? '-' : '';
        $prefix = $withPrefix ? 'Rp ' : '';

        $trimDecimal = static function (float $num): string {
            $formatted = number_format($num, 2, ',', '.');
            $formatted = rtrim($formatted, '0');
            return rtrim($formatted, ',');
        };

        if ($abs >= 1_000_000_000_000) {
            return $sign . $prefix . $trimDecimal($abs / 1_000_000_000_000) . ' Triliun';
        }

        if ($abs >= 1_000_000_000) {
            $inMiliar = round($abs / 1_000_000_000, 2);
            if ($inMiliar >= 1000.0) {
                return $sign . $prefix . $trimDecimal($abs / 1_000_000_000_000) . ' Triliun';
            }
            return $sign . $prefix . $trimDecimal($inMiliar) . ' Miliar';
        }

        if ($abs >= 1_000_000) {
            $inJuta = round($abs / 1_000_000, 2);
            if ($inJuta >= 1000.0) {
                return $sign . $prefix . $trimDecimal($abs / 1_000_000_000) . ' Miliar';
            }
            return $sign . $prefix . $trimDecimal($inJuta) . ' Jt';
        }

        return $sign . $prefix . number_format(round($abs), 0, ',', '.');
    }
}

