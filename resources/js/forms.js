import { reformat } from './format';
import { toast } from './overlays';

const messageFor = (el) => {
    const v = el.validity;
    const name = el.dataset.label ?? 'Kolom ini';
    if (v.customError) return el.validationMessage;
    if (v.valueMissing) return el.tagName === 'SELECT' ? `Pilih ${name.toLowerCase()}.` : `${name} wajib diisi.`;
    if (v.typeMismatch && el.type === 'email') return 'Format email belum benar, contoh: nama@toko.com.';
    if (v.tooShort) return `${name} minimal ${el.minLength} karakter.`;
    if (v.rangeUnderflow) return `${name} minimal ${el.min}.`;
    if (v.rangeOverflow) return el.type === 'date' ? `${name} tidak boleh melewati hari ini.` : `${name} maksimal ${el.max}.`;
    return `${name} belum sesuai.`;
};

export function showError(el, message) {
    const field = el.closest('.field') ?? el.parentElement;
    let note = field.querySelector('.field-error');
    if (!message) {
        el.removeAttribute('aria-invalid');
        return note?.remove();
    }
    if (!note) {
        note = document.createElement('p');
        note.className = 'field-error';
        note.id = `${el.id || el.name || 'field'}-error`;
        field.append(note);
    }
    note.textContent = message;
    el.setAttribute('aria-invalid', 'true');
    el.setAttribute('aria-describedby', note.id);
}

export function validate(form) {
    const fields = [...form.elements].filter((el) => el.willValidate && el.type !== 'hidden');
    const invalid = fields.filter((el) => {
        const bad = !el.validity.valid;
        showError(el, bad ? messageFor(el) : null);
        return bad;
    });
    if (invalid[0] && !invalid[0].checkVisibility()) toast('Ada kolom wajib yang belum diisi di baris tersembunyi. Hapus filter lalu periksa lagi.', 'danger');
    invalid[0]?.focus();
    return invalid.length === 0;
}

document.addEventListener('input', (e) => {
    const el = e.target;
    if (el.matches?.('[data-money]')) {
        const value = reformat(el);
        const max = Number(el.dataset.max || 0);
        el.setCustomValidity(max && value > max ? 'Jumlah melebihi sisa tagihan.' : '');
    }
    // Pesan dari server hilang begitu isiannya diperbaiki
    if (el.getAttribute?.('aria-invalid') === 'true' && el.validity?.valid) showError(el, null);
});

/** Pasang pesan server di kolomnya; yang tidak punya kolom tampil sebagai toast. */
function showServerErrors(form, errors) {
    let first = null;
    for (const [key, [message]] of Object.entries(errors)) {
        const [head, ...rest] = key.split('.');
        let el = form?.elements[head + rest.map((r) => `[${r}]`).join('')] ?? null;
        if (el?.type === 'hidden') el = el.closest('.field')?.querySelector('.input') ?? null;
        if (el instanceof HTMLElement) {
            showError(el, message);
            first ??= el;
        } else {
            toast(message, 'danger');
        }
    }
    first?.focus();
}

/** Kirim aksi ke server. Setelah berhasil, halaman dimuat ulang supaya semua angka ikut baru. */
export async function send(url, { body = null, form = null, button = null } = {}) {
    if (button?.getAttribute('aria-busy') === 'true') return;
    button?.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, {
            method: 'POST',
            body,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        });
        const data = await response.json().catch(() => ({}));
        if (response.ok || data.redirect) {
            if (data.redirect && data.redirect !== location.href) location.assign(data.redirect);
            else location.reload();
            return true;
        }
        if (response.status === 401 || response.status === 419) {
            toast('Sesi Anda sudah berakhir. Masuk lagi untuk melanjutkan.', 'danger');
        } else if (response.status === 422) {
            showServerErrors(form, data.errors ?? {});
        } else {
            toast(response.status === 403 ? 'Peran Anda tidak boleh melakukan ini.' : 'Gagal menyimpan. Coba sekali lagi.', 'danger');
        }
    } catch {
        toast('Tidak tersambung ke server. Data belum tersimpan.', 'danger');
    }
    button?.removeAttribute('aria-busy');
    return false;
}

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.dataset.validate !== undefined && !validate(form)) return e.preventDefault();
    if (form.dataset.submit === undefined) return;
    e.preventDefault();
    const check = new CustomEvent('validate', { cancelable: true, bubbles: true });
    if (!validate(form) || !form.dispatchEvent(check)) return;
    send(form.action, { body: new FormData(form, e.submitter), form, button: e.submitter });
});

// Cetak surat jalan: catat dulu jumlah cetaknya, lalu buka dialog cetak.
document.addEventListener('click', async (e) => {
    const button = e.target.closest('[data-print]');
    if (!button) return;
    if (button.dataset.print) {
        await fetch(button.dataset.print, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content } }).catch(() => {});
    }
    print();
});
