<?php

namespace App\Modules\Core\Demo;

use App\Modules\Core\Support\BranchContext;
use Illuminate\Support\Carbon;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Simulasi 12 bulan operasional toko baja, deterministik per hari. Hanya dipakai
 * DatabaseSeeder untuk mengisi data contoh; aplikasi membaca dari database.
 */
class DemoDataset
{
    public const ACCOUNTS = [
        ['id' => 1, 'name' => 'Hendra Wijaya', 'email' => 'owner@retailops.test', 'role' => 'owner', 'branch_id' => null, 'employee_id' => null],
        ['id' => 2, 'name' => 'Rina Marlina', 'email' => 'admin@retailops.test', 'role' => 'admin_kantor', 'branch_id' => 1, 'employee_id' => 5],
        ['id' => 3, 'name' => 'Agus Setiawan', 'email' => 'gudang@retailops.test', 'role' => 'kepala_gudang', 'branch_id' => 1, 'employee_id' => 6],
        ['id' => 4, 'name' => 'Dimas Prakoso', 'email' => 'sales@retailops.test', 'role' => 'sales', 'branch_id' => 1, 'employee_id' => 1],
    ];

    public array $branches = [];

    public array $categories = [];

    public array $units = [];

    public array $products = [];

    public array $variants = [];

    public array $suppliers = [];

    public array $customers = [];

    public array $employees = [];

    public array $users = [];

    public array $invoices = [];

    public array $purchases = [];

    public array $payables = [];

    public array $deliveries = [];

    public array $commissions = [];

    public array $expenses = [];

    public array $transfers = [];

    public array $opnames = [];

    public array $movements = [];

    public array $supplierPrices = [];

    public array $sellingPriceLogs = [];

    public array $audits = [];

    /** @var array<int, array<int, float>> stok[branch][variant] */
    public array $stock = [];

    private Randomizer $rng;

    private Carbon $today;

    /** @var array<string, int> "JENIS-cabang-tahun" => nomor terakhir */
    public array $sequence = [];

    private array $supplierIndex = [];

    public function __construct()
    {
        $this->rng = new Randomizer(new Mt19937(20260));
        $this->today = Carbon::today();
        $this->master();
        $this->simulate();
        $this->expenses();
        $this->audits();
    }

    private function r(int $min, int $max): int
    {
        return $this->rng->getInt($min, $max);
    }

    private function chance(int $percent): bool
    {
        return $this->r(1, 100) <= $percent;
    }

    private function pick(array $items): mixed
    {
        return array_values($items)[$this->r(0, count($items) - 1)];
    }

    private function number(string $prefix, object $branch, Carbon $date): string
    {
        $key = "$prefix-$branch->id-$date->year";
        $this->sequence[$key] = ($this->sequence[$key] ?? 0) + 1;
        $code = $branch->id === 1 ? '' : "$branch->code-";

        return sprintf('%s-%s%03d/%d', $prefix, $code, $this->sequence[$key], $date->year);
    }

    private function master(): void
    {
        foreach ([
            [1, BranchContext::multi() ? 'Pusat Cikarang' : 'Toko Cikarang', 'PST', 'Jl. Contoh Industri No. 18, Cikarang Utara, Bekasi 17530', '021-5550-1801'],
            [2, 'Cabang Karawang', 'KRW', 'Jl. Contoh Timur No. 77, Karawang Timur 41314', '0267-555-0177'],
            [3, 'Cabang Cibitung', 'CBT', 'Jl. Contoh Bosih No. 5, Cibitung, Bekasi 17520', '021-5550-0522'],
        ] as [$id, $name, $code, $address, $phone]) {
            if ($id > 1 && ! BranchContext::multi()) {
                break;
            }
            $this->branches[$id] = (object) (compact('id', 'name', 'code', 'address', 'phone') + ['is_active' => true]);
        }

        foreach ([
            1 => ['Plat', 'Plat hitam, bordes, galvanis, dan stainless'],
            2 => ['Profil & Hollow', 'Hollow, siku, dan CNP batang 6 meter'],
            3 => ['Pipa', 'Pipa galvanis medium'],
            4 => ['Besi Beton', 'Besi beton ulir dan wiremesh'],
            5 => ['Atap', 'Spandek dan penutup atap galvalum'],
        ] as $id => [$name, $description]) {
            $this->categories[$id] = (object) ['id' => $id, 'name' => $name, 'slug' => str($name)->slug()->value(), 'description' => $description, 'is_active' => true];
        }

        $this->units = array_map(fn ($u) => (object) $u, [
            ['id' => 1, 'name' => 'lembar', 'description' => 'Plat, spandek, wiremesh'],
            ['id' => 2, 'name' => 'batang', 'description' => 'Hollow, siku, CNP, pipa, besi beton'],
            ['id' => 3, 'name' => 'kg', 'description' => 'Penjualan timbang'],
            ['id' => 4, 'name' => 'pcs', 'description' => 'Aksesori dan baut'],
        ]);

        foreach ([
            [1, 'PT Contoh Baja Utama', 'Yulianto', '021-5551-2201', 'Jl. Contoh Pelabuhan No. 12, Cilegon', 30],
            [2, 'PT Sentra Plat Contoh', 'Melinda', '021-5551-8800', 'Kawasan Industri Contoh Blok C, Jakarta', 30],
            [3, 'CV Hollow Contoh Jaya', 'Bambang S.', '022-555-4410', 'Jl. Contoh Hatta No. 410, Bandung', 14],
            [4, 'PT Stainless Contoh Prima', 'Kevin T.', '021-5550-9925', 'Jl. Contoh Mogot KM 14, Jakarta', 45],
            [5, 'UD Atap Contoh Makmur', 'Siti N.', '0267-555-120', 'Jl. Contoh Klari No. 30, Karawang', 14],
            [6, 'PT Beton Contoh Perkasa', 'Rudi H.', '021-5557-3030', 'Jl. Contoh Bekasi KM 27, Bekasi', 30],
        ] as [$id, $name, $contact_person, $phone, $address, $payment_term_days]) {
            $this->suppliers[$id] = (object) (compact('id', 'name', 'contact_person', 'phone', 'address', 'payment_term_days') + ['is_active' => true]);
        }

        $customers = [
            ['Bengkel Las Contoh Jaya', 14, 40], ['CV Karya Konstruksi Contoh', 30, 150], ['Toko Bangunan Contoh Abadi', 30, 90], ['PT Fabrikasi Contoh Teknik', 45, 250],
            ['Bengkel Las Pak Contoh', 0, 0], ['CV Kanopi Contoh Indah', 14, 50], ['PT Gudang Contoh Sentosa', 45, 300], ['Toko Besi Contoh Baru', 30, 100],
            ['Karoseri Contoh Mandiri', 30, 180], ['Bengkel Pagar Contoh', 0, 0], ['CV Interior Contoh Kreasi', 14, 60], ['PT Kontraktor Contoh Graha', 45, 350],
            ['Toko Material Contoh Rejeki', 14, 45], ['Pembeli Tunai', 0, 0], ['CV Mesin Contoh Presisi', 30, 120], ['Bengkel Bubut Contoh', 14, 35],
        ];
        $cities = ['Cikarang', 'Karawang', 'Cibitung', 'Tambun', 'Bekasi Timur'];
        foreach ($customers as $i => [$name, $term, $limit]) {
            $id = $i + 1;
            $this->customers[$id] = (object) [
                'id' => $id, 'code' => sprintf('PLG-%03d', $id), 'name' => $name,
                'phone' => sprintf('0812-5550-%04d', 1100 + $i * 37),
                'address' => 'Jl. Contoh Raya No. '.(4 + $i * 3).', '.$cities[$i % 5],
                'payment_term_days' => $term, 'credit_limit' => $limit * 1_000_000,
                'branch_id' => null, 'is_active' => $id !== 16,
            ];
        }

        foreach ([
            [1, 1, 4, 'Dimas Prakoso', 'Sales', 1.00], [2, 1, null, 'Lestari Ayu', 'Sales', 1.00], [3, 2, null, 'Fajar Nugroho', 'Sales', 1.00],
            [4, 3, null, 'Wulan Sari', 'Sales', 1.25], [5, 1, 2, 'Rina Marlina', 'Admin Kantor', 0], [6, 1, 3, 'Agus Setiawan', 'Kepala Gudang', 0],
            [7, 2, 5, 'Yusuf Hidayat', 'Kepala Gudang', 0], [8, 1, null, 'Joko Susilo', 'Sopir', 0],
        ] as $i => [$id, $branch, $user, $name, $position, $rate]) {
            if (! isset($this->branches[$branch])) {
                continue;
            }
            $this->employees[$id] = (object) [
                'id' => $id, 'branch_id' => $branch, 'branch' => $this->branches[$branch], 'user_id' => $user, 'name' => $name, 'position' => $position,
                'phone' => sprintf('0813-5550-%04d', 2040 + $i * 51), 'commission_rate' => $rate, 'is_active' => true,
                'joined_at' => $this->today->copy()->subMonthsNoOverflow(14 + $i * 5)->startOfMonth(),
            ];
        }

        foreach (self::ACCOUNTS as $a) {
            $this->users[$a['id']] = (object) ($a + ['is_active' => true, 'must_change_password' => false, 'last_login_at' => now()->subMinutes(12 + $a['id'] * 47), 'last_login_ip' => '192.168.1.'.(20 + $a['id'])]);
        }
        if (BranchContext::multi()) {
            $this->users[5] = (object) ['id' => 5, 'name' => 'Yusuf Hidayat', 'email' => 'gudang.krw@retailops.test', 'role' => 'kepala_gudang', 'branch_id' => 2, 'employee_id' => 7, 'is_active' => true, 'must_change_password' => true, 'last_login_at' => null, 'last_login_ip' => null];
        }
        $this->users[6] = (object) ['id' => 6, 'name' => 'Teguh Contoh', 'email' => 'teguh@retailops.test', 'role' => 'sales', 'branch_id' => 1, 'employee_id' => null, 'is_active' => false, 'must_change_password' => false, 'last_login_at' => now()->subMonths(4), 'last_login_ip' => '192.168.1.40'];
        foreach ($this->users as $u) {
            $u->branch = $u->branch_id ? $this->branches[$u->branch_id] : null;
            $u->employee = $u->employee_id ? $this->employees[$u->employee_id] : null;
        }

        $this->catalog();
    }

    private function catalog(): void
    {
        // Modal diperkirakan dari berat teoritis baja (7,85 kg per m2 per mm).
        $sheet = fn (float $rate, array $thickness) => array_map(fn ($t) => [$t, '120x240', 1.2 * 2.4 * $t * 7.85 * $rate], $thickness);
        $hollow = fn (float $t, string $size, float $perimeter) => [$t, $size, $perimeter * $t * 7.85 * 6 * 14500];

        // kategori, nama, merek, satuan, stok minimum, supplier, target margin, [[tebal, ukuran, modal]]
        $catalog = [
            [1, 'Plat Hitam SS400', 'Lokal', 'lembar', 12, [1, 2], 15, $sheet(11200, [2, 3, 4, 5, 6, 8, 10, 12])],
            [1, 'Plat Bordes', 'Lokal', 'lembar', 8, [2, 1], 17, $sheet(12600, [2.3, 3, 4.5])],
            [1, 'Plat Galvanis', 'Lokal', 'lembar', 10, [2, 1], 18, $sheet(15800, [0.8, 1, 1.2, 2])],
            [1, 'Plat Stainless 304', 'Impor', 'lembar', 5, [4], 20, $sheet(41500, [1, 1.5, 2])],
            [2, 'Hollow Hitam', 'Lokal', 'batang', 25, [3], 18, [$hollow(1.2, '40x40x6000', .16), $hollow(1.6, '40x40x6000', .16), $hollow(2, '40x60x6000', .2)]],
            [2, 'Besi Siku', 'Lokal', 'batang', 20, [1, 3], 16, [[4, '40x40x6000', 14.5 * 11800], [5, '50x50x6000', 22.6 * 11800]]],
            [2, 'Kanal CNP', 'Lokal', 'batang', 20, [3, 1], 17, [[1.6, '100x50x6000', 15.9 * 13200], [2, '100x50x6000', 19.6 * 13200], [2.3, '125x50x6000', 25.4 * 13200]]],
            [3, 'Pipa Galvanis Medium', 'Lokal', 'batang', 15, [1], 18, [[2.3, '1 inci x 6000', 215000], [2.6, '1,5 inci x 6000', 342000]]],
            [4, 'Besi Beton Ulir', 'SNI', 'batang', 40, [6], 12, [[10, '12 m', 7.4 * 10400], [13, '12 m', 12.5 * 10400], [16, '12 m', 18.9 * 10400]]],
            [4, 'Wiremesh', 'SNI', 'lembar', 12, [6], 14, [[6, '210x540', 455000], [8, '210x540', 812000]]],
            [5, 'Spandek Galvalum', 'Lokal', 'lembar', 25, [5], 20, [[0.3, '100x600', 236000], [0.35, '100x600', 271000], [0.4, '100x600', 309000]]],
        ];
        $vid = 0;
        foreach ($catalog as $i => [$cat, $name, $brand, $unit, $min, $sup, $target, $variants]) {
            $pid = $i + 1;
            $p = (object) ['id' => $pid, 'category_id' => $cat, 'category' => $this->categories[$cat], 'name' => $name, 'brand' => $brand, 'base_unit' => $unit, 'min_stock' => $min, 'description' => null, 'is_active' => true, 'variants' => []];
            $prefix = collect(explode(' ', $name))->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 2)))->implode('');
            foreach ($variants as [$t, $size, $cost]) {
                $vid++;
                $cost = round($cost / 500) * 500;
                $p->variants[] = $this->variants[$vid] = (object) [
                    'id' => $vid, 'product_id' => $pid, 'product' => $p,
                    'sku' => sprintf('%s-%03d-%02d', $prefix, round($t * 10 * ($t < 1 ? 10 : 1)), $vid),
                    'barcode' => '899'.str_pad((string) (7100210 + $vid * 37), 10, '0', STR_PAD_LEFT), 'thickness' => $t, 'size' => $size, 'unit' => $unit,
                    'base_cost' => $cost, 'last_cost_price' => $cost, 'average_cost_price' => $cost,
                    'selling_price' => ceil($cost / (1 - $target / 100) / 1000) * 1000, 'target_margin_percent' => $target, 'is_active' => true,
                    'suppliers' => $sup, 'min_stock' => $min,
                ];
            }
            $this->products[$pid] = $p;
        }
    }

    private function move(object $branch, object $variant, string $type, float $qty, Carbon $at, string $refType, string $ref, ?string $note, int $userId): void
    {
        $this->stock[$branch->id][$variant->id] = ($this->stock[$branch->id][$variant->id] ?? 0) + $qty;
        $this->movements[] = (object) [
            'id' => count($this->movements) + 1, 'branch_id' => $branch->id, 'branch' => $branch, 'variant_id' => $variant->id, 'variant' => $variant,
            'type' => $type, 'qty' => $qty, 'unit_cost' => $variant->average_cost_price, 'reference_type' => $refType, 'reference' => $ref,
            'note' => $note, 'user' => $this->users[$userId], 'occurred_at' => $at, 'balance' => $this->stock[$branch->id][$variant->id],
        ];
    }

    private function costFrom(int $supplierId, object $variant): float
    {
        return round($variant->base_cost * ($this->supplierIndex["$supplierId-$variant->product_id"] ?? 1) / 500) * 500;
    }

    private function simulate(): void
    {
        $start = $this->today->copy()->subMonthsNoOverflow(12)->startOfMonth();
        foreach ($this->branches as $b) {
            foreach ($this->variants as $v) {
                $this->move($b, $v, 'adjustment', round($v->min_stock * $this->r(12, 30) / 10), $start->copy()->setTime(8, 0), 'Stok awal', '–', 'Saldo awal sistem', 3);
            }
        }

        $pending = [];
        $surge = [1, 3, 9]; // produk yang harga belinya baru saja naik
        for ($day = $start->copy(); $day <= $this->today; $day->addDay()) {
            if ($day->day === 3) {
                $recent = $day->diffInDays($this->today) < 31;
                foreach ($this->products as $p) {
                    foreach ($p->variants[0]->suppliers as $n => $sid) {
                        $k = "$sid-$p->id";
                        $step = $recent && in_array($p->id, $surge) ? $this->r(45, 80) : ($this->chance(45) ? $this->r(-18, 22) : 0);
                        $this->supplierIndex[$k] = ($this->supplierIndex[$k] ?? 1 + $n * .012) * (1 + $step / 1000);
                    }
                }
            }
            // Owner menyesuaikan harga jual tiap bulan, kecuali produk yang harga belinya baru saja naik
            if ($day->day === 5) {
                $this->reprice($day->copy(), $day->diffInDays($this->today) < 31 ? $surge : []);
            }

            foreach ($pending as $k => $po) {
                if ($po->due_receive <= $day) {
                    $this->receive($po, $day->copy());
                    unset($pending[$k]);
                }
            }
            if ($day->isSunday()) {
                continue;
            }
            foreach (BranchContext::multi() ? [1 => [1, 4], 2 => [0, 2], 3 => [0, 2]] : [1 => [2, 6]] as $bid => [$min, $max]) {
                $count = $this->r($min, $max) - ($day->isSaturday() ? 1 : 0);
                for ($i = 0; $i < $count; $i++) {
                    $this->sell($this->branches[$bid], $day->copy()->setTime($this->r(8, 16), $this->r(0, 59)));
                }
                if ($day->isMonday() || $day->isThursday()) {
                    array_push($pending, ...$this->reorder($this->branches[$bid], $day->copy(), $pending));
                }
            }
            if (BranchContext::multi() && ($day->day === 12 || $day->day === 24 || $day->isSameDay($this->today))) {
                $this->transfer($day->copy());
            }
            if ($day->day === 15 || $day->day === 28) {
                $this->opname($day->copy());
            }
        }
        $this->opname($this->today->copy(), true);
        foreach (['invoices', 'purchases', 'payables', 'deliveries', 'transfers'] as $k) {
            $this->$k = array_reverse($this->$k, true);
        }
        $this->commissions = array_reverse($this->commissions);
        $this->movements = array_reverse($this->movements);
    }

    private function reprice(Carbon $day, array $skip = []): void
    {
        foreach ($this->variants as $v) {
            if (in_array($v->product_id, $skip)) {
                continue;
            }
            $new = ceil($v->average_cost_price / (1 - $v->target_margin_percent / 100) / 1000) * 1000;
            if ($new != $v->selling_price) {
                $this->sellingPriceLogs[] = (object) ['variant' => $v, 'variant_id' => $v->id, 'old_price' => $v->selling_price, 'new_price' => $new, 'changed_at' => $day->copy()->setTime(9, 30), 'user' => $this->users[1]];
                $v->selling_price = $new;
            }
        }
    }

    /** Opname lama sudah disetujui owner; yang $pending belum mengubah stok. */
    private function opname(Carbon $day, bool $pending = false): void
    {
        $b = $pending ? $this->branches[1] : $this->pick($this->branches);
        $items = [];
        foreach ($this->rng->pickArrayKeys($this->variants, 3) as $vid) {
            $diff = $this->pick([-2, -1, -1, 1]);
            $system = $this->stock[$b->id][$vid];
            if ($system + $diff >= 0) {
                $reason = $diff < 0 ? $this->pick(['Barang cacat / karat', 'Selisih hitung fisik']) : 'Selisih hitung fisik';
                $items[] = (object) ['variant' => $this->variants[$vid], 'system_qty' => $system, 'counted_qty' => $system + $diff, 'diff' => $diff, 'reason' => $reason];
            }
        }
        if (! $items) {
            return;
        }
        $id = count($this->opnames) + 1;
        $at = $pending ? Carbon::now()->subMinutes(95) : $day->copy()->setTime(16, 30);
        $o = $this->opnames[$id] = (object) [
            'id' => $id, 'branch_id' => $b->id, 'opname_number' => $this->number('OPN', $b, $at), 'status' => $pending ? 'pending' : 'approved', 'creator' => $this->users[3],
            'decider' => $pending ? null : $this->users[1], 'created_at' => $at, 'decided_at' => $pending ? null : $day->copy()->setTime(17, 10), 'items' => $items,
        ];
        if (! $pending) {
            foreach ($items as $i) {
                $this->move($b, $i->variant, 'adjustment', $i->diff, $o->decided_at, 'Stok opname', $o->opname_number, $i->reason, 1);
            }
        }
    }

    private function sell(object $branch, Carbon $at): void
    {
        $isToday = $at->isSameDay($this->today);
        if ($at->isFuture()) {
            $at = now()->subMinutes($this->r(1, 20));
        }
        $customer = $this->customers[$this->r(1, 15)];
        $staff = $this->employees[match ($branch->id) {
            1 => $this->r(1, 2), 2 => 3, 3 => 4
        }];
        $status = $this->chance($isToday ? 25 : 0) ? 'draft' : ($this->chance(2) ? 'batal' : 'terkirim');

        $items = [];
        foreach ($this->rng->pickArrayKeys($this->variants, $this->r(1, 4)) as $vid) {
            $v = $this->variants[$vid];
            $qty = $this->r(1, max(3, (int) round($v->min_stock * .55)));
            if (($this->stock[$branch->id][$vid] ?? 0) < $qty) {
                continue;
            }
            $price = $v->selling_price;
            $discount = $this->chance(18) ? round($qty * $price * .02 / 1000) * 1000 : 0;
            $items[] = (object) ['variant_id' => $vid, 'variant' => $v, 'qty' => $qty, 'unit_price' => $price, 'cost_price_snapshot' => $v->average_cost_price, 'discount' => $discount, 'subtotal' => $qty * $price - $discount];
        }
        if (! $items) {
            return;
        }
        $subtotal = array_sum(array_column($items, 'subtotal'));
        $discount = $this->chance(10) ? round($subtotal * .01 / 1000) * 1000 : 0;
        $id = count($this->invoices) + 1;
        $inv = (object) [
            'id' => $id, 'branch_id' => $branch->id, 'branch' => $branch, 'customer_id' => $customer->id, 'customer' => $customer,
            'invoice_number' => $this->number('INV', $branch, $at), 'invoice_date' => $at, 'due_date' => $at->copy()->startOfDay()->addDays($customer->payment_term_days),
            'salesperson_employee_id' => $staff->id, 'salesperson' => $staff, 'items' => $items, 'subtotal' => $subtotal, 'discount' => $discount, 'tax' => 0,
            'total' => $subtotal - $discount, 'total_cost' => array_sum(array_map(fn ($i) => $i->qty * $i->cost_price_snapshot, $items)),
            'paid_amount' => 0, 'payments' => [], 'status' => $status, 'note' => null, 'creator' => $this->users[2], 'delivery' => null,
        ];
        $this->invoices[$id] = $inv;
        if ($status !== 'terkirim') {
            return;
        }
        foreach ($items as $i) {
            $this->move($branch, $i->variant, 'out', -$i->qty, $at, 'Penjualan', $inv->invoice_number, $customer->name, 2);
        }
        $this->collect($inv, $at);
        $this->deliver($inv, $at);
        $period = $at->format('Y-m');
        $this->commissions[] = (object) [
            'id' => count($this->commissions) + 1, 'employee_id' => $staff->id, 'employee' => $staff, 'branch_id' => $branch->id, 'branch' => $branch, 'invoice' => $inv,
            'sale_amount' => $inv->total, 'commission_rate' => $staff->commission_rate, 'commission_amount' => round($inv->total * $staff->commission_rate / 100), 'period' => $period,
            'status' => match ($period) {
                $this->today->format('Y-m') => 'pending',
                $this->today->copy()->subMonthNoOverflow()->format('Y-m') => 'approved',
                default => 'paid',
            },
        ];
    }

    private function collect(object $inv, Carbon $at): void
    {
        $term = $inv->customer->payment_term_days;
        $late = $inv->customer_id % 7 === 1 ? $this->r(15, 55) : $this->r(-6, 5);
        $final = $term === 0 ? $at->copy()->addMinutes(10) : $inv->due_date->copy()->addDays($late)->setTime(10, $this->r(0, 59));
        $plan = $term > 0 && $this->chance(30)
            ? [[$at->copy()->addDays(intdiv($term, 2)), round($inv->total * .4 / 10000) * 10000], [$final, null]]
            : [[$final, null]];
        foreach ($plan as [$date, $amount]) {
            if ($date->lt($at) || ($date->gt(now()) && $term > 0)) {
                continue;
            }
            $amount ??= $inv->total - $inv->paid_amount;
            $method = $term === 0 && $this->chance(60) ? 'cash' : 'transfer';
            $inv->payments[] = (object) ['payment_date' => $date, 'amount' => $amount, 'method' => $method, 'reference_number' => $method === 'transfer' ? 'TRF'.$date->format('ymd').$this->r(100, 999) : null, 'note' => null, 'user' => $this->users[2]];
            $inv->paid_amount += $amount;
        }
        $inv->status = match (true) {
            $inv->paid_amount >= $inv->total => 'lunas',
            $inv->paid_amount > 0 => 'sebagian_dibayar',
            default => 'terkirim',
        };
    }

    private function deliver(object $inv, Carbon $at): void
    {
        $date = $at->copy()->startOfDay()->addDays($this->r(0, 2));
        if (! $this->chance(68) || $date > $this->today) {
            return;
        }
        $age = $date->diffInDays($this->today);
        $status = match (true) {
            $age < 1 => $this->pick(['draft', 'dikirim']),
            $age < 9 => $this->chance(35) ? 'dikirim' : 'diterima',
            default => 'diterima',
        };
        [$driver, $plate] = $this->pick([['Joko Susilo', 'B 9123 XCT'], ['Mulyadi', 'T 8841 XCT'], ['Parman', 'B 9077 XCT']]);
        $id = count($this->deliveries) + 1;
        $inv->delivery = $this->deliveries[$id] = (object) [
            'id' => $id, 'branch_id' => $inv->branch_id, 'branch' => $inv->branch, 'invoice' => $inv, 'delivery_number' => $this->number('SJ', $inv->branch, $date),
            'delivery_date' => $date, 'recipient_name' => $inv->customer->name, 'address' => $inv->customer->address, 'driver_name' => $driver, 'vehicle_number' => $plate,
            'status' => $status, 'printed_count' => $status === 'draft' ? 0 : 1, 'note' => null,
            'items' => array_map(fn ($i) => (object) ['variant' => $i->variant, 'qty' => $i->qty, 'note' => null], $inv->items),
        ];
    }

    private function reorder(object $branch, Carbon $day, array $pending): array
    {
        $onOrder = [];
        foreach ($pending as $po) {
            if ($po->branch_id === $branch->id) {
                foreach ($po->items as $i) {
                    $onOrder[$i->variant_id] = true;
                }
            }
        }
        $groups = [];
        foreach ($this->variants as $v) {
            if (! isset($onOrder[$v->id]) && $this->stock[$branch->id][$v->id] <= $v->min_stock) {
                $groups[$v->suppliers[$this->chance(80) ? 0 : count($v->suppliers) - 1]][] = $v;
            }
        }
        $orders = [];
        foreach ($groups as $sid => $variants) {
            $items = [];
            foreach ($variants as $v) {
                $qty = ceil($v->min_stock * $this->r(14, 24) / 10 / 5) * 5;
                $cost = $this->costFrom($sid, $v);
                $items[] = (object) ['variant_id' => $v->id, 'variant' => $v, 'qty' => $qty, 'received_qty' => 0, 'cost_price' => $cost, 'discount' => 0, 'subtotal' => $qty * $cost];
            }
            $id = count($this->purchases) + 1;
            $total = array_sum(array_column($items, 'subtotal'));
            $orders[] = $this->purchases[$id] = (object) [
                'id' => $id, 'branch_id' => $branch->id, 'branch' => $branch, 'supplier_id' => $sid, 'supplier' => $this->suppliers[$sid],
                'po_number' => $this->number('PO', $branch, $day), 'order_date' => $day, 'received_date' => null, 'due_receive' => $day->copy()->addDays($this->r(2, 5)),
                'status' => $day->isSameDay($this->today) ? $this->pick(['draft', 'dikirim']) : 'dikirim', 'items' => $items,
                'subtotal' => $total, 'discount' => 0, 'tax' => 0, 'total' => $total, 'note' => null, 'creator' => $this->users[2], 'payable' => null,
            ];
        }

        return $orders;
    }

    private function receive(object $po, Carbon $day): void
    {
        $at = $day->copy()->setTime(7, 45);
        $partial = $day->diffInDays($this->today) < 12 && count($po->items) > 1 && $this->chance(60);
        foreach ($po->items as $n => $i) {
            if ($partial && $n === count($po->items) - 1) {
                continue;
            }
            $v = $i->variant;
            $onHand = max(0, array_sum(array_column($this->stock, $v->id)));
            $v->average_cost_price = round(($onHand * $v->average_cost_price + $i->qty * $i->cost_price) / ($onHand + $i->qty));
            $v->last_cost_price = $i->cost_price;
            $i->received_qty = $i->qty;
            $this->move($po->branch, $v, 'in', $i->qty, $at, 'Pembelian', $po->po_number, $po->supplier->name, 3);

            $key = "$po->supplier_id-$v->id";
            $previous = $this->lastSupplierPrice[$key] ?? null;
            if ($previous != $i->cost_price) {
                $this->supplierPrices[] = (object) ['supplier_id' => $po->supplier_id, 'supplier' => $po->supplier, 'variant_id' => $v->id, 'variant' => $v, 'cost_price' => $i->cost_price, 'previous_price' => $previous, 'effective_date' => $day, 'purchase' => $po];
                $this->lastSupplierPrice[$key] = $i->cost_price;
            }
        }
        $po->status = $partial ? 'diterima_sebagian' : 'diterima';
        $po->received_date = $day;

        // Utang hanya sebesar barang yang sudah diterima
        $value = array_sum(array_map(fn ($i) => $i->received_qty * $i->cost_price, $po->items));
        $term = $po->supplier->payment_term_days;
        $due = $day->copy()->addDays($term);
        $id = count($this->payables) + 1;
        $pay = (object) [
            'id' => $id, 'branch_id' => $po->branch_id, 'branch' => $po->branch, 'supplier_id' => $po->supplier_id, 'supplier' => $po->supplier, 'purchase' => $po,
            'payable_number' => $this->number('UTG', $po->branch, $day), 'total_amount' => $value, 'paid_amount' => 0, 'due_date' => $due, 'created_at' => $day, 'payments' => [], 'status' => 'unpaid',
        ];
        $settle = $due->copy()->addDays($this->chance(12) ? $this->r(4, 12) : $this->r(-4, 0));
        $plan = $this->chance(25) ? [[$day->copy()->addDays(intdiv($term, 2)), round($value / 2 / 10000) * 10000], [$settle, null]] : [[$settle, null]];
        foreach ($plan as [$date, $amount]) {
            if ($date <= $this->today) {
                $amount ??= $pay->total_amount - $pay->paid_amount;
                $pay->payments[] = (object) ['payment_date' => $date, 'amount' => $amount, 'method' => 'transfer', 'reference_number' => 'TRF'.$date->format('ymd').$this->r(100, 999), 'note' => null, 'user' => $this->users[2]];
                $pay->paid_amount += $amount;
            }
        }
        $pay->status = $pay->paid_amount >= $pay->total_amount ? 'paid' : ($pay->paid_amount > 0 ? 'partial' : 'unpaid');
        $this->payables[$id] = $po->payable = $pay;
    }

    /** @var array<string, float> */
    private array $lastSupplierPrice = [];

    private function transfer(Carbon $day): void
    {
        $from = $this->branches[1];
        $to = $this->branches[$this->r(2, 3)];
        $age = $day->diffInDays($this->today);
        $status = $age < 1 ? 'draft' : ($age < 8 ? 'dikirim' : 'diterima');
        $id = count($this->transfers) + 1;
        $items = [];
        foreach ($this->rng->pickArrayKeys($this->variants, 2) as $vid) {
            $qty = min(6, (int) floor($this->stock[1][$vid] / 3));
            if ($qty > 0) {
                $items[] = (object) ['variant' => $this->variants[$vid], 'qty' => $qty];
            }
        }
        if (! $items) {
            return;
        }
        $t = $this->transfers[$id] = (object) [
            'id' => $id, 'from_branch_id' => 1, 'from' => $from, 'to_branch_id' => $to->id, 'to' => $to, 'transfer_number' => $this->number('TRF', $from, $day),
            'transfer_date' => $day, 'status' => $status, 'note' => null, 'creator' => $this->users[3], 'items' => $items,
        ];
        foreach ($items as $i) {
            if ($status !== 'draft') {
                $this->move($from, $i->variant, 'transfer_out', -$i->qty, $day->copy()->setTime(9, 0), 'Transfer', $t->transfer_number, 'Ke '.$to->name, 3);
            }
            if ($status === 'diterima') {
                $this->move($to, $i->variant, 'transfer_in', $i->qty, $day->copy()->setTime(15, 0), 'Transfer', $t->transfer_number, 'Dari '.$from->name, 5);
            }
        }
    }

    private function expenses(): void
    {
        $plan = [
            [2, 'Sewa', 'Sewa gudang dan toko', [12, 5, 4.5], 0], [8, 'Transport', 'Solar dan perawatan truk', [4.8, 1.6, 1.4], 25],
            [14, 'Lain-lain', 'ATK, internet, dan konsumsi', [1.4, .5, .5], 30], [18, 'Transport', 'Solar dan tol pengiriman', [3.6, 1.2, 1], 25],
            [20, 'Listrik & Air', 'Tagihan listrik dan air', [3.2, 1.1, .9], 20], [25, 'Gaji', 'Gaji karyawan bulanan', [34, 13, 12], 0],
        ];
        for ($m = $this->today->copy()->subMonthsNoOverflow(12)->startOfMonth(); $m <= $this->today; $m->addMonth()) {
            foreach ($plan as [$d, $category, $description, $amounts, $noise]) {
                $date = $m->copy()->day($d);
                foreach ($date > $this->today ? [] : array_slice($amounts, 0, count($this->branches)) as $n => $juta) {
                    $this->expenses[] = (object) ['id' => count($this->expenses) + 1, 'branch_id' => $n + 1, 'branch' => $this->branches[$n + 1], 'category' => $category, 'description' => $description, 'amount' => round($juta * 1000 * (100 + $this->r(-$noise, $noise)) / 100) * 1000, 'expense_date' => $date, 'creator' => $this->users[1]];
                }
            }
        }
    }

    private function audits(): void
    {
        $log = fn ($at, $user, $action, $subject, $old = null, $new = null, $type = null, $id = null) => (object) ['created_at' => $at, 'user' => $user, 'action' => $action, 'subject' => $subject, 'subject_type' => $type, 'subject_id' => $id, 'old_values' => $old, 'new_values' => $new, 'ip_address' => '192.168.1.'.$this->r(20, 44)];
        $rows = [];
        foreach ($this->sellingPriceLogs as $l) {
            $rows[] = $log($l->changed_at, $l->user, 'ubah_harga_jual', $l->variant->sku, $l->old_price, $l->new_price, 'product_variant', $l->variant_id);
        }
        foreach (array_slice($this->supplierPrices, -14) as $p) {
            $rows[] = $log($p->effective_date->copy()->setTime(7, 45), $this->users[2], 'ubah_harga_beli', $p->variant->sku, $p->previous_price, $p->cost_price, 'product_variant', $p->variant_id);
        }
        foreach (array_slice($this->invoices, 0, 60) as $inv) {
            foreach ($inv->payments as $p) {
                $rows[] = $log($p->payment_date, $p->user, 'pembayaran', $inv->invoice_number, null, $p->amount, 'sales_invoice', $inv->id);
            }
        }
        for ($i = 0; $i < 18; $i++) {
            $rows[] = $log(now()->subHours(1 + $i * 9), $this->users[1 + $i % 4], 'login', 'Sesi aplikasi');
        }
        $rows[] = $log(now()->subHours(30), null, 'gagal_login', 'admin@retailops.test');
        $rows[] = $log(now()->subHours(52), $this->users[4], 'tolak_akses', 'Laporan laba rugi');
        $rows[] = $log(now()->subMonths(4), $this->users[1], 'nonaktifkan_pengguna', 'teguh@retailops.test', 'Aktif', 'Nonaktif', 'user', 6);
        $this->audits = $rows;
    }
}
