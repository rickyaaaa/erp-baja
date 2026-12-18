<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Data\Store;
use App\Modules\Core\Support\Access;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FrontEndTest extends TestCase
{
    public static function roles(): array
    {
        return ['owner' => [1], 'admin_kantor' => [2], 'kepala_gudang' => [3], 'sales' => [4]];
    }

    /** @return array<string, array{0: string, 1: ?string}> url dan gate tiap rute GET milik aplikasi */
    private function pages(): array
    {
        $invoice = Store::invoices()->first(fn ($i) => $i->delivery);
        $ids = [
            'sales' => $invoice?->id, 'deliveries' => $invoice?->delivery->id, 'purchases' => Store::purchases()->firstWhere('status', 'dikirim')?->id ?? Store::purchases()->firstWhere('status', 'diterima_sebagian')?->id,
            'payables' => Store::payables()->first()?->id, 'transfers' => Store::transfers()->first()?->id, 'expenses' => Store::expenses()->first()?->id,
            'opnames' => Store::opnames()->firstWhere('status', 'pending')?->id ?? Store::opnames()->first()?->id,
        ];
        $pages = [];
        foreach (Route::getRoutes() as $route) {
            /** @var RoutingRoute $route */
            $name = $route->getName();
            if (! in_array('GET', $route->methods()) || ! $name || ! in_array('auth', $route->gatherMiddleware())) {
                continue;
            }
            $can = collect($route->gatherMiddleware())->first(fn ($m) => str_starts_with($m, 'can:'));
            $params = [];
            foreach ($route->parameterNames() as $p) {
                $params[$p] = match (true) {
                    $name === 'sales.edit' => Store::invoices()->firstWhere('status', 'draft')?->id ?? $this->draft('sales_invoices'),
                    $name === 'purchases.edit' => Store::purchases()->firstWhere('status', 'draft')?->id ?? $this->draft('purchase_orders'),
                    $p === 'branch' || $p === 'variant' => 1,
                    default => $ids[explode('.', $name)[0]] ?? 1,
                };
            }
            $pages[$name] = [route($name, $params), $can ? substr($can, 4) : null];
        }

        return $pages;
    }

    /** Ubah satu dokumen yang terlihat pengguna menjadi draft supaya halaman ubahnya bisa dibuka. */
    private function draft(string $table): int
    {
        $id = ($table === 'sales_invoices' ? Store::invoices() : Store::purchases())->last()->id;
        DB::table($table)->where('id', $id)->update(['status' => 'draft']);
        Store::flush();

        return $id;
    }

    public function test_beranda_tamu_langsung_memuat_form_masuk(): void
    {
        $this->get('/')->assertOk()->assertSee('Masuk ke akun Anda');
        $this->getJson('/')->assertUnauthorized();
        $this->get('/penjualan')->assertRedirect('/masuk');
        $this->get('/masuk')->assertOk()->assertSee('Masuk ke akun Anda');
        $this->get('/lupa-password')->assertOk();
    }

    public function test_login_benar_dan_salah(): void
    {
        $this->from('/masuk')->post('/masuk', ['email' => 'owner@retailops.test', 'password' => 'salah'])->assertRedirect('/masuk')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/masuk', ['email' => 'owner@retailops.test', 'password' => config('retailops.demo_account_password')])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/keluar')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_demo_bisa_masuk_ke_dashboard_setiap_peran(): void
    {
        config(['retailops.demo_quick_login' => true]);
        $this->get('/')->assertOk()->assertSee('Masuk sebagai')->assertSeeInOrder(array_values(User::ROLES));

        foreach (['owner' => [self::OWNER, 'owner'], 'admin_kantor' => [self::ADMIN, 'admin'], 'kepala_gudang' => [self::GUDANG, 'warehouse'], 'sales' => [self::SALES, 'sales']] as $role => [$id, $view]) {
            $this->post(route('login.demo'), ['role' => $role])->assertRedirect('/');
            $this->assertAuthenticatedAs(User::findOrFail($id));
            $this->get('/')->assertOk()->assertViewIs('dashboard.'.$view);
            $this->post('/keluar')->assertRedirect('/masuk');
        }
    }

    public function test_login_demo_membatasi_peran_dan_akun_yang_bisa_masuk(): void
    {
        $this->get('/')->assertDontSee('Masuk sebagai');
        $this->post(route('login.demo'), ['role' => 'owner'])->assertNotFound();

        config(['retailops.demo_quick_login' => true]);
        $this->postJson(route('login.demo'), ['role' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('role');
        User::findOrFail(self::OWNER)->update(['is_active' => false]);
        $this->from('/')->post(route('login.demo'), ['role' => 'owner'])->assertRedirect('/')->assertSessionHasErrors('demo');
        $this->assertGuest();
    }

    #[DataProvider('roles')]
    public function test_setiap_halaman_mengikuti_hak_akses(int $id): void
    {
        $user = $this->loginAs($id);
        $failures = [];
        foreach ($this->pages() as $name => [$url, $ability]) {
            $expected = ! $ability || in_array($user->role, Access::MATRIX[$ability], true) ? 200 : 403;
            $response = $this->get($url);
            if ($response->status() !== $expected) {
                $failures[] = "$name $url: {$response->status()}, seharusnya $expected ".($response->exception?->getMessage() ?? '');
            }
            if ($expected === 200) {
                if (preg_match('/@(include|if|foreach|end\w+|php|can|class)\b|<x-|\{\{/', preg_replace('#<script.*?</script>#s', '', (string) $response->getContent()), $raw)) {
                    $failures[] = "$name: Blade mentah tampil ($raw[0])";
                }
                $panel = $this->get($url, ['X-Panel' => '1']);
                if ($panel->status() !== 200) {
                    $failures[] = "$name (panel): {$panel->status()}";
                }
            }
        }
        $this->assertSame([], $failures);
    }

    #[DataProvider('roles')]
    public function test_data_modal_dan_margin_tidak_terkirim_ke_peran_lain(int $id): void
    {
        $user = $this->loginAs($id);
        if ($user->role === 'owner') {
            $this->get(route('sales.create'))->assertSee('avg', false);

            return;
        }
        $inv = Store::invoices()->first(fn ($i) => $i->status === 'lunas');
        foreach (['dashboard', 'sales.index', 'products.index', 'stock.index'] as $name) {
            $this->get(route($name))->assertOk()->assertDontSee('Laba kotor')->assertDontSee('Nilai persediaan')->assertDontSee('HPP');
        }
        $this->get(route('sales.show', $inv->id))->assertDontSee('HPP')->assertDontSee('Laba kotor')->assertDontSee(rupiah($inv->items[0]->cost_price_snapshot));
        $this->get(route('products.show', 1))->assertDontSee('Harga beli')->assertDontSee('Margin');
        if ($user->can('sales.create')) {
            $html = $this->get(route('sales.create'))->getContent();
            preg_match('#data-source="variants">(.*?)</script>#s', $html, $m);
            foreach (json_decode($m[1], true) as $option) {
                $this->assertSame([], array_intersect(['cost', 'avg', 'target'], array_keys($option)));
            }
        }
        if ($user->role === 'kepala_gudang') {
            $this->get(route('purchases.index'))->assertDontSee('Rp');
            $this->get(route('purchases.index', ['ekspor' => 'csv']))->assertOk();
        }
    }

    public function test_sales_hanya_melihat_transaksi_miliknya(): void
    {
        $this->loginAs(4);
        $other = collect(Store::data()->invoices)->first(fn ($i) => $i->salesperson_employee_id !== 1);
        $this->get(route('sales.show', $other->id))->assertNotFound();
        $this->get(route('sales.print', $other->id))->assertNotFound();
        $this->assertTrue(Store::commissions()->every(fn ($c) => $c->employee_id === 1));
    }

    public function test_tabel_mencari_menyaring_mengurutkan_dan_mengekspor(): void
    {
        $this->loginAs(1);
        $this->get(route('sales.index', ['q' => 'tidak-ada-sama-sekali']))->assertOk()->assertSee('Tidak ada hasil yang cocok');
        $this->get(route('sales.index', ['status' => 'batal', 'urut' => 'total', 'arah' => 'asc', 'per' => 50]))->assertOk()->assertSee('Dibatalkan');
        $this->get(route('sales.index', ['hal' => 9999, 'urut' => 'password', 'dari' => 'ngawur', 'per' => 7]))->assertOk();
        $csv = $this->get(route('prices.index', ['ekspor' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Harga beli terakhir', $csv);
        $this->assertCount(count(Store::data()->variants) + 1, array_filter(explode("\n", $csv)));
        foreach (['karyawan', 'pelanggan', 'hari', 'ngawur'] as $by) {
            $this->get(route('reports.sales', ['per_' => $by, 'periode' => 'bulan-lalu']))->assertOk();
        }
        foreach (['hari-ini', '7-hari', 'bulan-lalu', 'tahun-ini', 'kustom'] as $p) {
            $this->get(route('dashboard', ['periode' => $p]))->assertOk();
            $this->get(route('reports.profit', ['periode' => $p]))->assertOk();
        }
    }

    public function test_hanya_owner_yang_bisa_mengganti_cabang(): void
    {
        $this->loginAs(2);
        $this->post(route('branch.switch'), ['branch' => 2])->assertForbidden();
        $this->loginAs(1);
        $this->post(route('branch.switch'), ['branch' => 2])->assertRedirect();
        $this->get(route('dashboard'))->assertOk()->assertSee('Cabang Karawang');
        $this->assertTrue(Store::invoices()->every(fn ($i) => $i->branch_id === 2));
    }

    public function test_surat_jalan_memuat_empat_lembar_berlabel(): void
    {
        $this->loginAs(3);
        $dn = Store::deliveries()->first();
        foreach (['ringkas', 'penuh'] as $mode) {
            $html = $this->get(route('deliveries.print', [$dn->id, 'tata' => $mode]))->assertOk()->getContent();
            $this->assertSame(4, substr_count($html, 'sj-'.$mode));
            $this->assertStringContainsString('Customer', $html);
        }
    }

    public function test_stok_sama_dengan_jumlah_pergerakannya(): void
    {
        $sum = [];
        foreach (Store::data()->movements as $m) {
            $sum[$m->branch_id][$m->variant_id] = ($sum[$m->branch_id][$m->variant_id] ?? 0) + $m->qty;
        }
        $this->assertEquals(Store::data()->stock, $sum);
    }
}
