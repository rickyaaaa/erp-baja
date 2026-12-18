<?php

namespace App\Modules\Core\Support;

/** Kamus tunggal label & varian badge (PRD bagian 8). */
class Status
{
    private const MAP = [
        'draft' => ['Draft', 'neutral'],
        'dikirim' => ['Dikirim', 'info'],
        'diterima' => ['Diterima', 'success'],
        'diterima_sebagian' => ['Diterima Sebagian', 'warning'],
        'dibatalkan' => ['Dibatalkan', 'void'],
        'batal' => ['Dibatalkan', 'void'],
        'terkirim' => ['Belum Dibayar', 'danger'],
        'unpaid' => ['Belum Dibayar', 'danger'],
        'sebagian_dibayar' => ['Dibayar Sebagian', 'warning'],
        'partial' => ['Dibayar Sebagian', 'warning'],
        'lunas' => ['Lunas', 'success'],
        'paid' => ['Lunas', 'success'],
        'komisi.pending' => ['Menunggu', 'warning'],
        'komisi.approved' => ['Disetujui', 'info'],
        'komisi.paid' => ['Dibayar', 'success'],
        'opname.pending' => ['Menunggu persetujuan', 'warning'],
        'opname.approved' => ['Disetujui', 'success'],
        'opname.rejected' => ['Ditolak', 'danger'],
        'stok.aman' => ['Aman', 'success'],
        'stok.menipis' => ['Menipis', 'warning'],
        'stok.habis' => ['Habis', 'danger'],
        'aktif' => ['Aktif', 'success'],
        'nonaktif' => ['Nonaktif', 'neutral'],
    ];

    public static function get(string $status): array
    {
        return self::MAP[$status] ?? [ucfirst(str_replace('_', ' ', $status)), 'neutral'];
    }

    public static function options(string ...$keys): array
    {
        $out = [];
        foreach ($keys as $k) {
            $value = str_contains($k, '.') ? explode('.', $k)[1] : $k;
            $out[$value] = self::get($k)[0];
        }

        return $out;
    }
}
