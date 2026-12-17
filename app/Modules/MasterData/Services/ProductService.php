<?php

namespace App\Modules\MasterData\Services;

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use Illuminate\Support\Facades\DB;

class ProductService
{
    /** @param array<int, array{id: ?int, thickness: float, size: string, sku: ?string, price: int, target: ?float}> $variants */
    public static function save(array $product, array $variants, ?int $id): int
    {
        return Store::write(function () use ($product, $variants, $id) {
            $id ? Ledger::update('products', $id, $product) : $id = Ledger::insert('products', $product);
            $existing = DB::table('product_variants')->where('product_id', $id)->get()->keyBy('id');
            $kept = [];
            foreach ($variants as $row) {
                // Varian lama dikenali dari id, atau dari ketebalan + ukuran yang sama bila pernah dinonaktifkan
                $old = $existing->get($row['id'] ?? 0) ?? $existing->first(fn ($v) => (float) $v->thickness === (float) $row['thickness'] && $v->size === $row['size'] && ! in_array($v->id, $kept, true));
                $sku = trim((string) ($row['sku'] ?? '')) ?: ($old->sku ?? self::sku($product['name'], (float) $row['thickness']));
                if (DB::table('product_variants')->where('sku', $sku)->where('id', '!=', $old->id ?? 0)->exists()) {
                    Ledger::fail("SKU $sku sudah dipakai varian lain.", 'variants');
                }
                $data = ['thickness' => $row['thickness'], 'size' => $row['size'], 'sku' => $sku, 'unit' => $product['base_unit'], 'selling_price' => $row['price'], 'is_active' => true];
                if (auth()->user()->can('view-margin') && isset($row['target'])) {
                    $data['target_margin_percent'] = $row['target'];
                }
                if ($old) {
                    Ledger::update('product_variants', $old->id, $data);
                    if ((float) $old->selling_price !== (float) $row['price']) {
                        Ledger::audit('ubah_harga_jual', 'product_variant', $old->id, $sku, (float) $old->selling_price, (float) $row['price']);
                    }
                    $kept[] = $old->id;
                } else {
                    $kept[] = $new = Ledger::insert('product_variants', $data + ['product_id' => $id, 'target_margin_percent' => $row['target'] ?? config('retailops.target_margin')]);
                    foreach (DB::table('branches')->pluck('id') as $branch) {
                        Ledger::insert('stocks', ['branch_id' => $branch, 'variant_id' => $new]);
                    }
                }
            }
            // Varian yang dihapus dari form dinonaktifkan supaya riwayatnya tetap utuh
            DB::table('product_variants')->where('product_id', $id)->whereNotIn('id', $kept)->update(['is_active' => false, 'updated_at' => now()]);

            return $id;
        });
    }

    private static function sku(string $name, float $thickness): string
    {
        $prefix = collect(preg_split('/\s+/', $name))->take(2)->map(fn ($w) => strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9]/', '', $w), 0, 2)))->implode('') ?: 'SKU';

        return sprintf('%s-%03d-%02d', $prefix, round($thickness * 10 * ($thickness < 1 ? 10 : 1)), DB::table('product_variants')->max('id') + 1);
    }

    public static function price(object $variant, int $price, float $target): void
    {
        Store::write(function () use ($variant, $price, $target) {
            Ledger::update('product_variants', $variant->id, ['selling_price' => $price, 'target_margin_percent' => $target]);
            if ((float) $price !== $variant->selling_price) {
                Ledger::audit('ubah_harga_jual', 'product_variant', $variant->id, $variant->sku, $variant->selling_price, (float) $price);
            }
        });
    }
}
