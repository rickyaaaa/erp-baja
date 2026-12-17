{{-- Pilihan cabang pada form; cukup isian tersembunyi selama aplikasi dipakai satu toko --}}
@props(['options', 'value' => null, 'wrap' => ''])
@if (App\Modules\Core\Support\BranchContext::multi())<x-select label="Cabang" name="branch_id" :options="$options" :value="$value" :wrap="$wrap" {{ $attributes }} />
@else<input type="hidden" name="branch_id" value="{{ $value ?: array_key_first($options) }}">@endif
