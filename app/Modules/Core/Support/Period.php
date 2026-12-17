<?php

namespace App\Modules\Core\Support;

use Illuminate\Support\Carbon;

/** Filter periode bersama untuk dashboard dan laporan. */
class Period
{
    public const OPTIONS = [
        'hari-ini' => 'Hari ini',
        '7-hari' => '7 hari terakhir',
        'bulan-ini' => 'Bulan ini',
        'bulan-lalu' => 'Bulan lalu',
        'tahun-ini' => 'Tahun ini',
        'kustom' => 'Rentang kustom',
    ];

    public function __construct(public string $key, public Carbon $from, public Carbon $to) {}

    public static function fromRequest(string $default = 'bulan-ini'): self
    {
        $key = request()->query('periode', $default);
        $key = isset(self::OPTIONS[$key]) ? $key : $default;
        $today = Carbon::today();

        [$from, $to] = match ($key) {
            'hari-ini' => [$today->copy(), $today->copy()],
            '7-hari' => [$today->copy()->subDays(6), $today->copy()],
            'bulan-lalu' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'tahun-ini' => [$today->copy()->startOfYear(), $today->copy()],
            'kustom' => [self::parse('dari', $today->copy()->startOfMonth()), self::parse('sampai', $today->copy())],
            default => [$today->copy()->startOfMonth(), $today->copy()],
        };
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return new self($key, $from->startOfDay(), $to->endOfDay());
    }

    private static function parse(string $param, Carbon $fallback): Carbon
    {
        $value = request()->query($param);

        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? rescue(fn () => Carbon::createFromFormat('!Y-m-d', $value), $fallback, false) : $fallback;
    }

    public function previous(): self
    {
        if (in_array($this->key, ['bulan-ini', 'bulan-lalu'])) {
            $from = $this->from->copy()->subMonthNoOverflow();
            $to = $this->key === 'bulan-lalu' ? $from->copy()->endOfMonth() : $this->to->copy()->subMonthNoOverflow();

            return new self('kustom', $from, $to);
        }
        if ($this->key === 'tahun-ini') {
            return new self('kustom', $this->from->copy()->subYear(), $this->to->copy()->subYear());
        }
        $days = (int) $this->from->diffInDays($this->to->copy()->startOfDay()) + 1;

        return new self('kustom', $this->from->copy()->subDays($days), $this->to->copy()->subDays($days));
    }

    public function label(): string
    {
        if ($this->from->isSameDay($this->to)) {
            return tanggal($this->from, 'j M Y');
        }
        $start = $this->from->isSameMonth($this->to) ? 'j' : ($this->from->isSameYear($this->to) ? 'j M' : 'j M Y');

        return tanggal($this->from, $start).' – '.tanggal($this->to, 'j M Y');
    }

    /** Parameter URL agar daftar detail terbuka dengan rentang yang sama. */
    public function query(): array
    {
        return ['dari' => $this->from->format('Y-m-d'), 'sampai' => $this->to->format('Y-m-d')];
    }
}
