<?php

namespace App\Modules\Core\Support;

use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Pencarian, filter, sorting, dan pagination di server yang tercermin di URL.
 * Antarmukanya sama dengan yang dibutuhkan trait Livewire WithTable, jadi
 * komponen <x-data-table> tidak berubah saat sumber datanya menjadi Eloquent.
 */
class Table
{
    public array $columns = [];

    public array $filters = [];

    public bool $searchable = false;

    public bool $hasDates = false;

    public string $sort = '';

    public string $direction = 'asc';

    public int $perPage = 25;

    public int $page = 1;

    public int $lastPage = 1;

    public int $total = 0;

    public Collection $rows;

    public Collection $all;

    private array $searchKeys = [];

    private ?string $dateKey = null;

    private function __construct(private Collection $source, private string $name) {}

    public static function make(iterable $rows, string $name = 'data'): self
    {
        return new self(collect($rows), $name);
    }

    /** @param array<int, array{0: string, 1?: string|Closure|null, sort?: bool, class?: string, export?: Closure, csv?: bool, as?: string}> $columns label, key; `csv` hanya ikut di unduhan, `as` judulnya di unduhan */
    public function columns(array $columns): self
    {
        $this->columns = array_values(array_filter($columns));

        return $this;
    }

    public function search(string ...$keys): self
    {
        $this->searchKeys = $keys;
        $this->searchable = true;

        return $this;
    }

    /** @param string|Closure $key properti yang dibandingkan, atau closure fn ($row, $value): bool */
    public function filter(string $param, string $label, array $options, string|Closure|null $key = null): self
    {
        $this->filters[$param] = ['label' => $label, 'options' => $options, 'key' => $key ?? $param, 'value' => (string) request()->query($param, '')];

        return $this;
    }

    public function dates(string $key): self
    {
        $this->dateKey = $key;
        $this->hasDates = true;

        return $this;
    }

    public function sortBy(string $key, string $direction = 'asc'): self
    {
        $this->sort = $key;
        $this->direction = $direction;

        return $this;
    }

    public function build(): self
    {
        $rows = $this->source;

        if ($q = mb_strtolower(trim((string) request()->query('q', '')))) {
            $words = preg_split('/\s+/', $q);
            $rows = $rows->filter(function ($row) use ($words) {
                $text = mb_strtolower(implode(' ', array_map(fn ($k) => (string) data_get($row, $k), $this->searchKeys)));

                return collect($words)->every(fn ($w) => str_contains($text, $w));
            });
        }
        foreach ($this->filters as $f) {
            if ($f['value'] !== '' && array_key_exists($f['value'], $f['options'])) {
                $rows = $rows->filter(fn ($row) => $f['key'] instanceof Closure ? $f['key']($row, $f['value']) : (string) data_get($row, $f['key']) === $f['value']);
            }
        }
        if ($this->dateKey) {
            [$from, $to] = [self::date('dari'), self::date('sampai')];
            $rows = $rows->when($from, fn ($c) => $c->filter(fn ($r) => data_get($r, $this->dateKey) >= $from))
                ->when($to, fn ($c) => $c->filter(fn ($r) => data_get($r, $this->dateKey) <= $to->endOfDay()));
        }

        $sortable = collect($this->columns)->filter(fn ($c) => $c['sort'] ?? false)->pluck(1)->all();
        if (in_array(request()->query('urut'), $sortable, true)) {
            $this->sort = request()->query('urut');
            $this->direction = request()->query('arah') === 'desc' ? 'desc' : 'asc';
        }
        if ($this->sort) {
            // Pada urutan terbaru dulu, dokumen bertanggal sama ikut diurutkan dari yang terakhir dibuat
            $rows = ($this->direction === 'desc' ? $rows->sortByDesc(fn ($r) => data_get($r, 'id')) : $rows)->sortBy(fn ($r) => data_get($r, $this->sort), SORT_REGULAR, $this->direction === 'desc');
        }

        $this->all = $rows->values();
        $this->total = $this->all->count();
        if (request()->query('ekspor') === 'csv') {
            throw new HttpResponseException($this->csv());
        }
        $per = (int) request()->query('per', 25);
        $this->perPage = in_array($per, [25, 50, 100], true) ? $per : 25;
        $this->lastPage = max(1, (int) ceil($this->total / $this->perPage));
        $this->page = min(max(1, (int) request()->query('hal', 1)), $this->lastPage);
        $this->rows = $this->all->forPage($this->page, $this->perPage)->values();

        return $this;
    }

    private static function date(string $param): ?Carbon
    {
        $value = request()->query($param);

        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? rescue(fn () => Carbon::createFromFormat('!Y-m-d', $value), null, false) : null;
    }

    public function isFiltered(): bool
    {
        return collect(request()->query())->only([...array_keys($this->filters), 'q', 'dari', 'sampai'])->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    }

    public function url(array $params): string
    {
        $query = array_filter([...request()->query(), ...$params], fn ($v) => $v !== null && $v !== '');

        return request()->url().($query ? '?'.http_build_query($query) : '');
    }

    public function sortUrl(string $key): string
    {
        $desc = $this->sort === $key && $this->direction === 'asc';

        return $this->url(['urut' => $key, 'arah' => $desc ? 'desc' : 'asc', 'hal' => null]);
    }

    private function csv()
    {
        $columns = array_filter($this->columns, fn ($c) => ! empty($c[1]) && $c[0] !== '');

        return response()->streamDownload(function () use ($columns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}");
            fputcsv($out, array_map(fn ($c) => $c['as'] ?? $c[0], $columns), ';', '"', '');
            foreach ($this->all as $row) {
                fputcsv($out, array_map(function ($c) use ($row) {
                    $value = $c['export'] ?? null ? $c['export']($row) : data_get($row, $c[1]);
                    if ($value instanceof \DateTimeInterface) {
                        return $value->format('d/m/Y');
                    }

                    // Cegah teks dibaca sebagai formula oleh Excel
                    return is_string($value) && preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
                }, $columns), ';', '"', '');
            }
            fclose($out);
        }, $this->name.'-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
