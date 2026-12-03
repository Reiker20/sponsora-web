<?php

namespace App\Support;

class Money
{
    public const DECIMALS = 2;

    public const FIELDS = [
        'nominal', 'nominal_transfer', 'nominal_tervalidasi',
        'nominal_usulan', 'nominal_disalurkan', 'target_dana',
    ];

    /** "1.500.000,50" / "1500000.50" / "1500000" => "1500000.50" */
    public static function parse(mixed $value): mixed
    {
        if ($value === null || is_bool($value) || is_array($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $s = trim(str_replace(['Rp', 'rp', ' ', "\u{00A0}"], '', (string) $value));
        if ($s === '') {
            return '';
        }

        if (str_contains($s, ',')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }

        return $s;
    }

    /** 1500000.5 => "1.500.000,50" */
    public static function number(mixed $value): string
    {
        return number_format((float) $value, self::DECIMALS, ',', '.');
    }

    /** 1500000.5 => "Rp 1.500.000,50" */
    public static function format(mixed $value): string
    {
        return 'Rp ' . self::number($value);
    }

    /** Nilai awal untuk input: 1500000.00 => "1.500.000" */
    public static function input(mixed $value): string
    {
        $canonical = self::parse($value);
        if ($canonical === null || $canonical === '' || ! is_numeric($canonical)) {
            return (string) ($value ?? '');
        }
        $text = self::number($canonical);

        return str_ends_with($text, ',00') ? substr($text, 0, -3) : $text;
    }

    public static function round(mixed $value): float
    {
        return round((float) $value, self::DECIMALS);
    }

    public static function equals(mixed $a, mixed $b): bool
    {
        return abs(self::round($a) - self::round($b)) < 0.005;
    }
}