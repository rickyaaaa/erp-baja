{{--
    Pilihan dengan pencarian. `source` menunjuk <x-source name="...">.
    Memancarkan event `choose` berisi opsi terpilih.
--}}
@props(['source', 'label', 'name' => null, 'value' => null, 'placeholder' => 'Cari…', 'required' => false, 'labelled' => true])
<div class="field min-w-0" x-data="combobox({ name: @js($source), value: @js($value) })" {{ $attributes }}>
    <label class="{{ $labelled ? 'label' : 'sr-only' }}" :for="id">{{ $label }}</label>
    <div class="relative">
        <input class="input pr-8" type="text" role="combobox" autocomplete="off" spellcheck="false" x-ref="input" x-model="query" :id="id"
            aria-autocomplete="list" :aria-expanded="open" :aria-controls="id + '-list'" :aria-activedescendant="open ? id + '-' + active : null"
            data-label="{{ $label }}" placeholder="{{ $placeholder }}" @required($required)
            @focus="$el.select()" @click="show()" @input="type()" @blur="hide()"
            @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter="enter($event)" @keydown.escape="if (open) { $event.preventDefault(); hide() }">
        <x-icon name="chevrons-up-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-ink-3" />
    </div>
    @if ($name)<input type="hidden" name="{{ $name }}" :value="value">@endif
    <ul popover="manual" x-ref="list" :id="id + '-list'" role="listbox" aria-label="{{ $label }}" class="menu max-h-72 overflow-y-auto">
        <template x-for="(option, i) in results" :key="option.id">
            <li role="option" :id="id + '-' + i" :aria-selected="i === active" @mousedown.prevent="choose(option)" @mousemove="active = i"
                class="flex items-center gap-3 rounded-sm px-2.5 py-2 aria-selected:bg-primary-soft">
                <template x-if="option.thickness"><x-thickness dynamic /></template>
                <span class="min-w-0 flex-1"><span class="block truncate font-medium" x-text="option.label"></span><span class="block truncate text-xs text-ink-2" x-text="option.hint"></span></span>
                <span class="text-right text-xs text-ink-2 tabular-nums" x-text="aside(option)"></span>
            </li>
        </template>
        <li x-show="!results.length" class="px-2.5 py-3 text-ink-2">Tidak ada yang cocok. Coba kata kunci lain.</li>
    </ul>
</div>
