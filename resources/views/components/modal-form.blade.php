{{-- Isi form di dalam modal: field + footer tombol --}}
@props(['action', 'submit' => 'Simpan'])
<x-form :action="$action" {{ $attributes }}>
    <div class="grid gap-4 p-5 sm:grid-cols-2">{{ $slot }}</div>
    <div class="sticky bottom-0 flex justify-end gap-2 border-t border-line bg-white px-5 py-3.5"><x-button data-close>Batal</x-button><x-button type="submit" variant="primary">{{ $submit }}</x-button></div>
</x-form>
