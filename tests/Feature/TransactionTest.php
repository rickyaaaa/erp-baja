<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Data\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    private function stock(int $branch, int $variant): float
    {
        return (float) DB::table('stocks')->where(['branch_id' => $branch, 'variant_id' => $variant])->value('qty_on_hand');
    }

    /** Varian aktif dengan stok cukup di cabang itu, di luar opname yang menunggu persetujuan. */
    private function variant(int $branch = 1, float $min = 10, int $skip = 0): object
    {
        $waiting = DB::table('stock_opname_items')->join('stock_opnames', 'stock_opnames.id', '=', 'stock_opname_id')->where('status', 'pending')->pluck('variant_id');
        $id = DB::table('stocks')->where('branch_id', $branch)->where('qty_on_hand', '>=', $min)->whereNotIn('variant_id', $waiting)->orderBy('variant_id')->skip($skip)->value('variant_id');

        return DB::table('product_variants')->find($id);
    }

    private function sale(object $v, array $extra = []): array
    {
        return $extra + [
            'customer_id' => 1, 'invoice_date' => today()->format('Y-m-d'), 'term' => 30, 'salesperson_employee_id' => 1, 'branch_id' => 1, 'discount' => '0', 'paid' => '0', 'then' => 'issue',
            'items' => json_encode([['variant_id' => $v->id, 'qty' => 2, 'unit_price' => (float) $v->selling_price, 'discount' => 0]]),
        ];
    }

    /** Kirim seperti browser: semua isian berupa teks. */
    private function submit(string $url, array $data = []): TestResponse
    {
        array_walk_recursive($data, fn (&$v) => $v = $v === null ? null : (string) $v);

        return $this->postJson($url, $data);
    }

    private function assertLedgerMatchesStock(): void
    {
        $sum = DB::table('stock_movements')->selectRaw('branch_id, variant_id, sum(qty) q')->groupBy('branch_id', 'variant_id')->get();
        foreach ($sum as $s) {
            $this->assertEqualsWithDelta($this->stock($s->branch_id, $s->variant_id), $s->q, 0.001);
        }
    }

    public function test_penjualan_mengurangi_stok_mencatat_komisi_lalu_dikirim_dan_dilunasi(): void
    {
        $this->loginAs(self::ADMIN);
        $v = $this->variant();
        $before = $this->stock(1, $v->id);

        $this->submit(route('sales.store'), $this->sale($v, ['then' => 'draft']))->assertOk();
        $id = (int) DB::table('sales_invoices')->max('id');
        $this->assertSame('draft', DB::table('sales_invoices')->find($id)->status);
        $this->assertEquals($before, $this->stock(1, $v->id), 'draft tidak mengurangi stok');

        $this->submit(route('sales.issue', $id))->assertOk();
        $inv = DB::table('sales_invoices')->find($id);
        $this->assertSame('terkirim', $inv->status);
        $this->assertEquals($before - 2, $this->stock(1, $v->id));
        $this->assertEquals(2 * $v->average_cost_price, $inv->total_cost);
        $rate = DB::table('employees')->find(1)->commission_rate;
        $this->assertDatabaseHas('commission_records', ['sales_invoice_id' => $id, 'commission_amount' => round($inv->total * $rate / 100), 'status' => 'pending']);
        $this->submit(route('sales.issue', $id))->assertUnprocessable();
        $this->assertEquals($before - 2, $this->stock(1, $v->id), 'terbit dua kali tidak mengurangi stok dua kali');

        $this->submit(route('deliveries.store'), ['sales_invoice_id' => $id, 'delivery_date' => today()->format('Y-m-d'), 'recipient_name' => 'Budi', 'address' => 'Jalan Baja 1', 'driver_name' => 'Asep', 'vehicle_number' => 'B 1 AA'])->assertOk();
        $dn = DB::table('delivery_notes')->where('sales_invoice_id', $id)->value('id');
        $this->submit(route('deliveries.received', $dn))->assertUnprocessable();
        $this->submit(route('deliveries.send', $dn))->assertOk();
        $this->submit(route('sales.cancel', $id))->assertUnprocessable();
        $this->submit(route('deliveries.received', $dn))->assertOk();

        $pay = ['payment_date' => today()->format('Y-m-d'), 'method' => 'transfer'];
        $this->submit(route('sales.pay', $id), $pay + ['amount' => rupiah($inv->total + 1)])->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->submit(route('sales.pay', $id), $pay + ['amount' => 'Rp 1.000'])->assertOk();
        $this->assertSame('sebagian_dibayar', DB::table('sales_invoices')->find($id)->status);
        $this->submit(route('sales.pay', $id), $pay + ['amount' => (string) (int) ($inv->total - 1000)])->assertOk();
        $this->assertSame('lunas', DB::table('sales_invoices')->find($id)->status);
        $this->assertEquals($inv->total, DB::table('receivable_payments')->where('sales_invoice_id', $id)->sum('amount'));
        $this->get(route('sales.show', $id))->assertOk()->assertSee('Sudah dibayar penuh');
        $this->assertLedgerMatchesStock();
    }

    public function test_penjualan_yang_stoknya_kurang_tidak_menyimpan_apa_pun(): void
    {
        $this->loginAs(self::ADMIN);
        $v = $this->variant();
        $count = DB::table('sales_invoices')->count();
        $items = json_encode([['variant_id' => $v->id, 'qty' => $this->stock(1, $v->id) + 1, 'unit_price' => (float) $v->selling_price, 'discount' => 0]]);
        $this->submit(route('sales.store'), $this->sale($v, ['items' => $items]))->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame($count, DB::table('sales_invoices')->count());
        $this->assertLedgerMatchesStock();
    }

    public function test_membatalkan_invoice_mengembalikan_stok_dan_menghapus_komisi(): void
    {
        $this->loginAs(self::ADMIN);
        $v = $this->variant();
        $before = $this->stock(1, $v->id);
        $this->submit(route('sales.store'), $this->sale($v))->assertOk();
        $id = (int) DB::table('sales_invoices')->max('id');
        $this->submit(route('sales.cancel', $id))->assertOk();
        $this->assertEquals($before, $this->stock(1, $v->id));
        $this->assertDatabaseMissing('commission_records', ['sales_invoice_id' => $id]);
        $this->assertLedgerMatchesStock();
    }

    public function test_sales_tidak_bisa_mengubah_harga_atau_menjual_di_bawah_modal(): void
    {
        $this->loginAs(self::SALES);
        $v = $this->variant();
        $items = fn ($price, $discount) => json_encode([['variant_id' => $v->id, 'qty' => 1, 'unit_price' => $price, 'discount' => $discount]]);
        $this->submit(route('sales.store'), $this->sale($v, ['items' => $items(1, 0), 'salesperson_employee_id' => 2]))->assertOk();
        $inv = DB::table('sales_invoices')->orderByDesc('id')->first();
        $this->assertEquals($v->selling_price, $inv->total, 'harga mengikuti daftar harga');
        $this->assertEquals(auth()->user()->employee_id, $inv->salesperson_employee_id);

        $response = $this->submit(route('sales.store'), $this->sale($v, ['items' => $items(1, (int) $v->selling_price - 1)]))->assertUnprocessable();
        $this->assertStringNotContainsString((string) (int) $v->average_cost_price, $response->getContent());
    }

    public function test_pembelian_diterima_bertahap_menambah_stok_harga_rata_rata_dan_utang(): void
    {
        $this->loginAs(self::ADMIN);
        $v = $this->variant();
        $before = $this->stock(1, $v->id);
        $cost = (float) $v->last_cost_price + 10000;
        $this->submit(route('purchases.store'), [
            'supplier_id' => 1, 'order_date' => today()->format('Y-m-d'), 'term' => 14, 'branch_id' => 1, 'discount' => '0', 'then' => 'order',
            'items' => json_encode([['variant_id' => $v->id, 'qty' => 10, 'unit_price' => $cost, 'discount' => 0]]),
        ])->assertOk();
        $po = (int) DB::table('purchase_orders')->max('id');
        $item = DB::table('purchase_order_items')->where('purchase_order_id', $po)->value('id');
        $this->assertEquals($before, $this->stock(1, $v->id));

        $this->loginAs(self::GUDANG);
        $receive = fn ($qty) => $this->submit(route('purchases.receive.store', $po), ['received_date' => today()->format('Y-m-d'), 'qty' => [$item => $qty]]);
        $receive(11)->assertUnprocessable();
        $receive(4)->assertOk();
        $this->assertSame('diterima_sebagian', DB::table('purchase_orders')->find($po)->status);
        $receive(6)->assertOk();
        $this->assertSame('diterima', DB::table('purchase_orders')->find($po)->status);
        $this->assertEquals($before + 10, $this->stock(1, $v->id));
        $after = DB::table('product_variants')->find($v->id);
        $this->assertEquals($cost, $after->last_cost_price);
        $this->assertGreaterThan($v->average_cost_price, $after->average_cost_price);
        $this->assertLessThan($cost, $after->average_cost_price);

        $debt = DB::table('supplier_payables')->where('purchase_order_id', $po)->get();
        $this->assertCount(1, $debt);
        $this->assertEquals(10 * $cost, $debt[0]->total_amount);
        $this->submit(route('payables.pay', $debt[0]->id), [])->assertForbidden();
        $this->loginAs(self::ADMIN);
        $this->submit(route('payables.pay', $debt[0]->id), ['amount' => (string) (int) (10 * $cost), 'payment_date' => today()->format('Y-m-d'), 'method' => 'transfer'])->assertOk();
        $this->assertSame('paid', DB::table('supplier_payables')->find($debt[0]->id)->status);
        $this->assertLedgerMatchesStock();
    }

    public function test_transfer_dan_opname_memindahkan_stok(): void
    {
        $this->loginAs(self::OWNER);
        $v = $this->variant();
        [$a, $b] = [$this->stock(1, $v->id), $this->stock(2, $v->id)];
        $this->submit(route('transfers.store'), ['from_branch_id' => 1, 'to_branch_id' => 2, 'transfer_date' => today()->format('Y-m-d'), 'items' => json_encode([['variant_id' => $v->id, 'qty' => 3]])])->assertOk();
        $id = (int) DB::table('stock_transfers')->max('id');
        $this->submit(route('transfers.receive', $id))->assertUnprocessable();
        $this->submit(route('transfers.send', $id))->assertOk();
        $this->assertEquals([$a - 3, $b], [$this->stock(1, $v->id), $this->stock(2, $v->id)]);
        $this->submit(route('transfers.receive', $id))->assertOk();
        $this->assertEquals([$a - 3, $b + 3], [$this->stock(1, $v->id), $this->stock(2, $v->id)]);

        $this->submit(route('stock.opname.store'), ['branch_id' => 1, 'rows' => json_encode([['variant_id' => $v->id, 'count' => 1, 'reason' => null]])])->assertUnprocessable();
        $this->submit(route('stock.opname.store'), ['branch_id' => 1, 'rows' => json_encode([['variant_id' => $v->id, 'count' => 1, 'reason' => 'Barang rusak']])])->assertOk();
        $this->assertEquals(1, $this->stock(1, $v->id), 'opname owner langsung disetujui');
        $this->assertSame('approved', DB::table('stock_opnames')->latest('id')->value('status'));
        $this->assertLedgerMatchesStock();
    }

    public function test_opname_gudang_menunggu_persetujuan_owner(): void
    {
        $this->loginAs(self::GUDANG);
        $v = $this->variant();
        $before = $this->stock(1, $v->id);
        $row = fn ($count) => ['branch_id' => 1, 'rows' => json_encode([['variant_id' => $v->id, 'count' => $count, 'reason' => 'Selisih hitung fisik']])];

        $this->submit(route('stock.opname.store'), $row($before - 2))->assertOk();
        $id = (int) DB::table('stock_opnames')->max('id');
        $this->assertSame('pending', DB::table('stock_opnames')->find($id)->status);
        $this->assertEquals($before, $this->stock(1, $v->id), 'stok belum berubah sebelum disetujui');
        $this->submit(route('stock.opname.store'), $row($before - 1))->assertUnprocessable();
        $this->submit(route('opnames.approve', $id))->assertForbidden();
        $this->get(route('opnames.show', $id))->assertOk()->assertSee('Menunggu owner menyetujui')->assertDontSee('Setujui dan sesuaikan stok');

        // Penjualan sesudah jam hitung tetap terhitung: yang diterapkan selisihnya
        $this->loginAs(self::OWNER);
        $this->submit(route('sales.store'), $this->sale($v, ['margin_confirmed' => 1]))->assertOk();
        $this->get(route('opnames.show', $id))->assertOk()->assertSee('Setujui dan sesuaikan stok');
        $this->submit(route('opnames.approve', $id))->assertOk();
        $this->assertEquals($before - 4, $this->stock(1, $v->id));
        $this->assertSame(self::OWNER, (int) DB::table('stock_opnames')->find($id)->decided_by);
        $this->submit(route('opnames.approve', $id))->assertUnprocessable();
        $this->assertLedgerMatchesStock();

        $this->loginAs(self::GUDANG);
        $now = $this->stock(1, $v->id);
        $this->submit(route('stock.opname.store'), $row($now + 1))->assertOk();
        $id = (int) DB::table('stock_opnames')->max('id');
        $this->loginAs(self::OWNER);
        $this->submit(route('opnames.reject', $id))->assertUnprocessable();
        $this->submit(route('opnames.reject', $id), ['rejection_reason' => 'Hitung ulang rak depan'])->assertOk();
        $this->assertDatabaseHas('stock_opnames', ['id' => $id, 'status' => 'rejected', 'rejection_reason' => 'Hitung ulang rak depan']);
        $this->assertEquals($now, $this->stock(1, $v->id), 'opname ditolak tidak mengubah stok');
        $this->assertDatabaseHas('audit_logs', ['action' => 'opname_ditolak', 'subject_id' => $id]);
    }

    public function test_terbit_dengan_margin_di_bawah_target_perlu_konfirmasi(): void
    {
        $this->loginAs(self::OWNER);
        $v = $this->variant(skip: 1);
        $before = $this->stock(1, $v->id);
        // Di atas harga modal tetapi di bawah target margin
        $price = ceil($v->average_cost_price * 1.02);
        $low = fn (array $extra) => $this->sale($v, $extra + ['items' => json_encode([['variant_id' => $v->id, 'qty' => 2, 'unit_price' => $price, 'discount' => 0]])]);
        $invoices = DB::table('sales_invoices')->count();

        $this->submit(route('sales.store'), $low([]))->assertUnprocessable()->assertJsonValidationErrors('margin_confirmed');
        $this->assertSame($invoices, DB::table('sales_invoices')->count(), 'tanpa konfirmasi tidak ada yang tersimpan');
        $this->assertEquals($before, $this->stock(1, $v->id));

        $this->submit(route('sales.store'), $low(['margin_confirmed' => 1]))->assertOk();
        $id = (int) DB::table('sales_invoices')->max('id');
        $this->assertSame('terkirim', DB::table('sales_invoices')->find($id)->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'margin_rendah', 'subject_id' => $id]);

        // Draft boleh disimpan; konfirmasinya diminta saat terbit
        $this->submit(route('sales.store'), $low(['then' => 'draft']))->assertOk();
        $draft = (int) DB::table('sales_invoices')->max('id');
        $this->get(route('sales.show', $draft))->assertOk()->assertSee('Margin di bawah target. Tetap terbitkan?');
        $this->submit(route('sales.issue', $draft))->assertUnprocessable();
        $this->submit(route('sales.issue', [$draft, 'margin_confirmed' => 1]))->assertOk();
        $this->assertSame('terkirim', DB::table('sales_invoices')->find($draft)->status);

        // Varian yang marginnya di atas target tidak meminta konfirmasi
        $healthy = DB::table('product_variants')->whereIn('id', DB::table('stocks')->where('branch_id', 1)->where('qty_on_hand', '>=', 10)->pluck('variant_id'))
            ->whereRaw('(selling_price - average_cost_price) * 100 >= selling_price * target_margin_percent')->first();
        $this->submit(route('sales.store'), $this->sale($healthy))->assertOk();
        $this->assertDatabaseMissing('audit_logs', ['action' => 'margin_rendah', 'subject_id' => DB::table('sales_invoices')->max('id')]);
    }

    public function test_komisi_disetujui_lalu_dibayar(): void
    {
        $this->loginAs(self::OWNER);
        $row = DB::table('commission_records')->where('status', 'pending')->first();
        $key = ['employee' => $row->employee_id, 'period' => $row->period];
        $this->submit(route('commissions.approve', $key))->assertOk();
        $this->assertSame('approved', DB::table('commission_records')->find($row->id)->status);
        $this->submit(route('commissions.pay', $key))->assertOk();
        $this->assertSame('paid', DB::table('commission_records')->find($row->id)->status);
    }

    public function test_master_data_pengeluaran_dan_pengaturan_tersimpan(): void
    {
        $this->loginAs(self::OWNER);
        $this->submit(route('products.save'), ['name' => 'Plat Uji', 'category_id' => 1, 'base_unit' => 'lembar', 'min_stock' => 5, 'is_active' => 1, 'variants' => json_encode([['id' => null, 'thickness' => 1.2, 'size' => '4x8', 'sku' => 'UJI-12', 'price' => 250000, 'target' => 15]])])->assertOk();
        $this->assertDatabaseHas('product_variants', ['sku' => 'UJI-12', 'selling_price' => 250000]);
        $this->submit(route('prices.save', 1), ['price' => 'Rp 999.000', 'target' => 20])->assertOk();
        $this->assertDatabaseHas('product_variants', ['id' => 1, 'selling_price' => 999000]);
        $this->submit(route('expenses.save'), ['amount' => 'Rp 75.000', 'category' => 'Transport', 'description' => 'Solar uji', 'expense_date' => today()->format('Y-m-d'), 'branch_id' => 1])->assertOk();
        $this->assertDatabaseHas('expenses', ['description' => 'Solar uji', 'amount' => 75000]);
        $this->submit(route('customers.save'), ['name' => 'PT Uji', 'phone' => '0812', 'address' => 'Jalan Uji', 'payment_term_days' => 14, 'credit_limit' => '0'])->assertOk();
        $this->assertDatabaseHas('customers', ['name' => 'PT Uji']);
        foreach (['products.index', 'prices.index', 'expenses.index', 'customers.index'] as $name) {
            $this->get(route($name))->assertOk();
        }
    }

    public function test_akun_baru_wajib_ganti_password_dan_akun_nonaktif_tidak_bisa_masuk(): void
    {
        $this->loginAs(self::OWNER);
        $this->submit(route('users.save'), ['name' => 'Rina Uji', 'email' => 'rina@uji.test', 'role' => 'admin_kantor', 'branch_id' => 1, 'password' => 'sementara1'])->assertOk();
        $user = User::where('email', 'rina@uji.test')->firstOrFail();
        $this->actingAs($user);
        $this->get('/')->assertRedirect(route('password.change'));
        $this->submit(route('password.update'), ['password' => 'rahasia-baru', 'password_confirmation' => 'rahasia-baru'])->assertOk();
        $this->assertTrue(Hash::check('rahasia-baru', $user->fresh()->password));
        $this->actingAs($user->fresh())->get('/')->assertOk();

        $this->loginAs(self::OWNER);
        $this->submit(route('users.toggle', $user->id))->assertOk();
        $this->post('/keluar');
        $this->post('/masuk', ['email' => 'rina@uji.test', 'password' => 'rahasia-baru'])->assertSessionHasErrors('email');
        $this->loginAs(self::OWNER);
        $this->submit(route('users.toggle', self::OWNER))->assertUnprocessable();
    }

    public static function forbidden(): array
    {
        return [
            'sales mencatat bayar' => [self::SALES, 'sales.pay', 1], 'sales membuat surat jalan' => [self::SALES, 'deliveries.store', null], 'gudang membuat invoice' => [self::GUDANG, 'sales.store', null],
            'gudang memesan' => [self::GUDANG, 'purchases.store', null], 'admin mengubah harga' => [self::ADMIN, 'prices.save', 1], 'admin opname' => [self::ADMIN, 'stock.opname.store', null],
            'admin menyimpan pengguna' => [self::ADMIN, 'users.save', null], 'admin memuat ulang data' => [self::ADMIN, 'settings.reset', null], 'sales menambah pengeluaran' => [self::SALES, 'expenses.save', null],
        ];
    }

    #[DataProvider('forbidden')]
    public function test_aksi_di_luar_peran_ditolak(int $user, string $route, ?int $id): void
    {
        $this->loginAs($user);
        $this->submit(route($route, $id))->assertForbidden();
    }

    public function test_dokumen_cabang_lain_tidak_bisa_disentuh(): void
    {
        $this->loginAs(self::ADMIN);
        $other = collect(Store::data()->invoices)->first(fn ($i) => $i->branch_id !== auth()->user()->branch_id && $i->status === 'terkirim');
        $this->submit(route('sales.pay', $other->id), ['amount' => '1000', 'payment_date' => today()->format('Y-m-d'), 'method' => 'cash'])->assertNotFound();
        $this->submit(route('sales.cancel', $other->id))->assertNotFound();
    }
}
