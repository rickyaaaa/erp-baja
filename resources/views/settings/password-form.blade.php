<x-panel title="Reset password" :description="$u->name.' · '.$u->email" :action="route('users.password.save', $u->id)">
    <x-input label="Password baru" name="password" id="reset-password" type="password" minlength="8" autocomplete="new-password" :hint="$u->id === auth()->id() ? 'Minimal 8 karakter.' : 'Minimal 8 karakter. '.$u->name.' wajib menggantinya saat masuk berikutnya.'" wrap="sm:col-span-2" />
</x-panel>
