@if ($lowStock->isEmpty())
    <x-empty-state icon="circle-check" title="Semua stok di atas minimum" />
@else
    <table class="dt"><thead><tr><th>Varian</th><th class="num max-sm:pr-5!">Stok</th><th class="num max-sm:hidden">Minimum</th></tr></thead><tbody>
        @foreach ($lowStock->take(6) as $s)<tr><td>@can('stock.card')<a href="{{ route('stock.card', [$s->branch_id, $s->variant_id]) }}" data-drawer class="inline-block hover:underline"><x-variant :variant="$s->variant" /></a>@else<x-variant :variant="$s->variant" />@endcan @unless (App\Modules\Core\Support\BranchContext::id())<span class="sub ml-7.5">{{ $s->branch->name }}</span>@endunless</td><td @class(['num font-semibold max-sm:pr-5!', 'text-danger' => $s->qty_on_hand <= 0, 'text-warning' => $s->qty_on_hand > 0])>{{ angka($s->qty_on_hand) }}</td><td class="num text-ink-2 max-sm:hidden">{{ angka($s->min_stock) }} {{ $s->variant->unit }}</td></tr>@endforeach
    </tbody></table>
@endif
