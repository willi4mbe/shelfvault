<?php

namespace App\Support;

final class Barcode
{
    public static function isValid(string $code): bool
    {
        if (preg_match('/^(\d{8}|\d{12}|\d{13}|\d{14})$/', $code) !== 1) {
            return false;
        }

        $sum = 0;

        foreach (array_reverse(str_split(substr($code, 0, -1))) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 3 : 1);
        }

        return (10 - $sum % 10) % 10 === (int) substr($code, -1);
    }

    /**
     * An American UPC-A is the same product as its EAN-13 with a leading zero, and scanners return either.
     *
     * @return array<int, string>
     */
    public static function variants(string $code): array
    {
        $code = trim($code);
        $variants = [$code];

        if (preg_match('/^\d{11,14}$/', $code) === 1) {
            $digits = ltrim($code, '0');

            foreach ([12, 13, 14] as $length) {
                if (strlen($digits) <= $length) {
                    $variants[] = str_pad($digits, $length, '0', STR_PAD_LEFT);
                }
            }
        }

        return array_values(array_unique($variants));
    }
}
