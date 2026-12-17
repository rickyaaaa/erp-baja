@props(['branch', 'compact' => false])
@php $co = config('retailops.company'); @endphp
<div class="flex items-center gap-3">@if ($co['logo'] ?? null)<img src="{{ $co['logo'] }}" alt="" class="max-h-10 max-w-24 object-contain">@else<x-logo :word="false" />@endif<div><p @class(['font-semibold', 'text-lg' => ! $compact, 'text-sm leading-tight' => $compact])>{{ $co['name'] }}</p><p class="text-xs leading-snug text-ink-2">@if (App\Modules\Core\Support\BranchContext::multi()){{ $branch->address }} · {{ $branch->phone }}@else{{ $co['address'] }} · {{ $co['phone'] }}@endif</p></div></div>
