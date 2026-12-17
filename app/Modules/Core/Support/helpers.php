<?php

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /** 1234567 => "Rp 1.234.567" (minus memakai tanda minus tipografis). */
    function rupiah(int|float|null $value, bool $prefix = true): string
    {
        $value = round((float) $value);
        $text = number_format(abs($value), 0, ',', '.');

        return ($value < 0 ? '−' : '').($prefix ? "Rp\u{00A0}" : '').$text;
    }
}

if (! function_exists('rupiah_ringkas')) {
    /** Untuk ruang sempit: 1250000000 => "Rp 1,25 M". */
    function rupiah_ringkas(int|float|null $value): string
    {
        $abs = abs((float) $value);
        [$div, $unit, $dec] = match (true) {
            $abs >= 1e9 => [1e9, "\u{00A0}M", 2],
            $abs >= 1e6 => [1e6, "\u{00A0}jt", 1],
            default => [1, '', 0],
        };

        return ($value < 0 ? '−' : '')."Rp\u{00A0}".number_format($abs / $div, $dec, ',', '.').$unit;
    }
}

if (! function_exists('angka')) {
    /** Angka tanpa desimal berlebih: 12.5 => "12,5", 1200 => "1.200". */
    function angka(int|float|null $value, int $decimals = 2): string
    {
        $text = number_format(abs((float) $value), $decimals, ',', '.');
        $text = str_contains($text, ',') ? rtrim(rtrim($text, '0'), ',') : $text;

        return ($value < 0 ? '−' : '').$text;
    }
}

if (! function_exists('persen')) {
    function persen(int|float|null $value, int $decimals = 1, bool $signed = false): string
    {
        $sign = $value < 0 ? '−' : ($signed && $value > 0 ? '+' : '');

        return $sign.number_format(abs((float) $value), $decimals, ',', '.').'%';
    }
}

if (! function_exists('tanggal')) {
    function tanggal(CarbonInterface|string|null $date, string $format = 'd/m/Y'): string
    {
        return $date ? Carbon::parse($date)->locale('id')->translatedFormat($format) : '–';
    }
}

if (! function_exists('waktu')) {
    function waktu(CarbonInterface|string|null $date): string
    {
        return tanggal($date, 'd/m/Y H:i');
    }
}

if (! function_exists('margin_persen')) {
    /** Margin dihitung terhadap harga jual. */
    function margin_persen(float $price, float $cost): float
    {
        return $price > 0 ? ($price - $cost) / $price * 100 : 0;
    }
}
