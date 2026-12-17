// Filter, sorting, dan pagination memuat ulang hanya badan tabel.
// Tanpa JavaScript, form dan tautannya tetap bekerja sebagai GET biasa.
export const dataTable = () => ({
    loading: false,
    filtered: false,
    more: false,
    token: 0,

    init() {
        this.filtered = this.isFiltered();
        this.$root.addEventListener('click', (e) => {
            const link = e.target.closest('a[data-dt]');
            if (!link || e.metaKey || e.ctrlKey || e.shiftKey) return;
            e.preventDefault();
            this.load(link.href);
        });
    },

    isFiltered() {
        return [...(this.$refs.filters?.elements ?? [])].some((el) => el.name && el.value !== '');
    },

    apply() {
        const url = new URL(location.href);
        for (const el of this.$refs.filters.elements) {
            if (!el.name) continue;
            if (el.value === '') url.searchParams.delete(el.name);
            else url.searchParams.set(el.name, el.value);
        }
        url.searchParams.delete('hal');
        this.filtered = this.isFiltered();
        this.load(url);
    },

    reset() {
        for (const el of this.$refs.filters.elements) if (el.name) el.value = '';
        this.apply();
    },

    async load(url) {
        const token = ++this.token;
        this.loading = true;
        try {
            const response = await fetch(url, { headers: { Accept: 'text/html' } });
            if (!response.ok || response.redirected) return location.assign(url);
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (token !== this.token) return;
            const fresh = page.querySelector(`[data-dt-body="${this.$refs.body.dataset.dtBody}"]`);
            if (!fresh) return location.assign(url);
            this.$refs.body.innerHTML = fresh.innerHTML;
            history.replaceState(null, '', url);
        } catch {
            window.toast('Daftar gagal dimuat. Periksa koneksi lalu coba lagi.', 'danger');
        } finally {
            if (token === this.token) this.loading = false;
        }
    },
});
