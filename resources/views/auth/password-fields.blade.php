<div class="contents" x-data="{ next: '', again: '' }">
    @if ($current ?? true)<x-input label="Password lama" name="current_password" type="password" autocomplete="current-password" wrap="sm:col-span-2" />@endif
    <x-input label="Password baru" name="password" type="password" minlength="8" hint="Minimal 8 karakter." autocomplete="new-password" x-model="next" />
    <x-input label="Ulangi password baru" name="password_confirmation" type="password" autocomplete="new-password" x-model="again" x-effect="$el.setCustomValidity(again && again !== next ? 'Password belum sama.' : '')" />
</div>
