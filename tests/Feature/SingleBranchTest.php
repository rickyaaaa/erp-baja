<?php

namespace Tests\Feature;

use App\Modules\Core\Data\Store;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Mode satu toko (MULTI_BRANCH=false): tidak ada jejak fitur cabang, transaksi tetap berjalan. */
class SingleBranchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['retailops.multi_branch' => false]);
        app(DatabaseSeeder::class)->run();
    }

    public function test_halaman_tidak_menyebut_cabang(): void
    {
        $this->assertSame(1, DB::table('branches')->count());
        $mentions = [];
        foreach ([self::OWNER, self::ADMIN, self::GUDANG, self::SALES] as $id) {
            $user = $this->loginAs($id);
            $ids = ['sales' => Store::invoices()->first()->id, 'purchases' => Store::purchases()->firstWhere('status', 'dikirim')?->id ?? 1];
            foreach (Route::getRoutes() as $route) {
                $name = (string) $route->getName();
                $can = collect($route->gatherMiddleware())->first(fn ($m) => str_starts_with($m, 'can:'));
                if (! in_array('GET', $route->methods()) || ! in_array('auth', $route->gatherMiddleware()) || in_array($name, ['sales.edit', 'purchases.edit', 'purchases.receive']) || ($can && ! $user->can(substr($can, 4)))) {
                    continue;
                }
                $params = array_fill_keys($route->parameterNames(), $ids[explode('.', $name)[0]] ?? 1);
                $html = $this->get(route($name, $name === 'stock.card' ? [1, 1] : $params))->assertOk()->getContent();
                $text = strip_tags(preg_replace('#<(script|style).*?</\1>#s', '', $html));
                if (preg_match('/.{0,40}cabang.{0,40}/iu', $text, $found)) {
                    $mentions[] = "$name ($user->role): $found[0]";
                }
            }
        }
        $this->assertSame([], $mentions);
    }

    public function test_fitur_cabang_tertutup_dan_penjualan_owner_tercatat_ke_toko(): void
    {
        $this->loginAs(self::OWNER);
        foreach (['transfers.index', 'branches.index', 'reports.branches'] as $name) {
            $this->get(route($name))->assertForbidden();
        }
        $this->post(route('branch.switch'), ['branch' => 1])->assertForbidden();
        $stock = DB::table('stocks')->where('qty_on_hand', '>=', 2)->first();
        $this->postJson(route('sales.store'), [
            'customer_id' => '1', 'invoice_date' => today()->format('Y-m-d'), 'term' => '0', 'salesperson_employee_id' => '1', 'then' => 'issue',
            'items' => json_encode([['variant_id' => $stock->variant_id, 'qty' => 1, 'unit_price' => 5000000, 'discount' => 0]]),
        ])->assertOk();
        $this->assertEquals($stock->qty_on_hand - 1, DB::table('stocks')->find($stock->id)->qty_on_hand);
    }
}
