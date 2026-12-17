import { source } from './combobox';

let key = 0;

/**
 * Editor baris item untuk invoice dan pembelian. Angka di layar hanya
 * pratinjau; total tetap dihitung ulang di server saat menyimpan.
 */
export default ({ mode, rows = [], discount = 0, branch = null, party = null, term = 0 }) => ({
    mode,
    rows: [],
    discount,
    paid: 0,
    term,
    tried: false,
    party: null,

    init() {
        Alpine.store('branch', String(branch ?? ''));
        const variants = source('variants');
        this.party = source(mode === 'sale' ? 'customers' : 'suppliers').find((o) => o.id === party) ?? null;
        if (this.party && !rows.length) this.term = this.party.term;
        const filled = rows.map((r) => ({ ...this.blank(), ...r, item: variants.find((v) => v.id === r.variant_id) ?? null })).filter((r) => r.item);
        this.rows = filled.length ? filled : [this.blank()];
        this.$root.closest('form')?.addEventListener('validate', (e) => {
            this.tried = true;
            const badRow = this.filled.length === 0 || this.rows.some((r) => this.error(r));
            if (!badRow && this.discount > this.subtotal) {
                e.preventDefault();
                window.toast('Diskon melebihi subtotal.', 'danger');
                return;
            }
            if (!badRow && this.paid > this.total) {
                e.preventDefault();
                window.toast('Jumlah dibayar melebihi total invoice.', 'danger');
                return;
            }
            if (badRow) {
                e.preventDefault();
                window.toast('Periksa baris item yang ditandai merah.', 'danger');
                this.$nextTick(() => this.$root.querySelector('[data-invalid="true"] input')?.focus());
            }
        });
    },

    chooseParty(option) {
        this.party = option;
        this.term = option.term;
    },

    /** Isi yang dikirim ke server. */
    get payload() {
        return JSON.stringify(this.filled.map((r) => ({ variant_id: r.item.id, qty: r.qty, unit_price: r.price, discount: r.discount })));
    },

    blank: () => ({ key: ++key, item: null, qty: 1, price: 0, discount: 0 }),

    pick(row, option) {
        row.item = option;
        row.price = mode === 'purchase' ? option.cost : option.price;
        this.$nextTick(() => {
            const qty = this.$root.querySelector(`[data-row="${row.key}"] [data-qty]`);
            qty?.focus();
            qty?.select();
        });
    },
    add() {
        this.rows.push(this.blank());
        const added = this.rows.at(-1).key;
        this.$nextTick(() => this.$root.querySelector(`[data-row="${added}"] input`)?.focus());
    },
    duplicate(index) {
        this.rows.splice(index + 1, 0, { ...this.rows[index], key: ++key });
    },
    remove(index) {
        this.rows.splice(index, 1);
        if (!this.rows.length) this.rows.push(this.blank());
    },

    get filled() {
        return this.rows.filter((r) => r.item);
    },
    lineTotal: (r) => Math.max(0, (Number(r.qty) || 0) * r.price - r.discount),
    get subtotal() {
        return this.rows.reduce((sum, r) => sum + this.lineTotal(r), 0);
    },
    get total() {
        return Math.max(0, this.subtotal - this.discount);
    },
    get balance() {
        return Math.max(0, this.total - this.paid);
    },

    onHand: (item) => Number(item.stocks?.[Alpine.store('branch')] ?? 0),
    stockFor(row) {
        const used = this.rows.filter((r) => r !== row && r.item?.id === row.item?.id).reduce((s, r) => s + Number(r.qty || 0), 0);
        return this.onHand(row.item) - used;
    },
    error(row) {
        if (!row.item) return this.rows.length > 1 || this.filled.length === 0 ? 'Pilih produk, atau hapus baris ini.' : null;
        if (!(Number(row.qty) > 0)) return 'Jumlah harus lebih dari 0.';
        if (mode === 'sale' && Number(row.qty) > this.stockFor(row)) return `Stok tidak cukup. Tersedia ${this.$num(Math.max(0, this.stockFor(row)))} ${row.item.unit}.`;
        if (!(row.price > 0)) return 'Harga wajib diisi.';
        if (row.discount > row.qty * row.price) return 'Diskon melebihi nilai baris.';
        return null;
    },
    // Kesalahan stok langsung tampil; sisanya menunggu percobaan simpan.
    visibleError(row) {
        const message = this.error(row);
        return message && (this.tried || (row.item && message.startsWith('Stok'))) ? message : null;
    },

    /* Margin hanya dihitung bila server mengirim harga modal (peran Owner). */
    margin(row) {
        const total = this.lineTotal(row);
        return row.item?.avg && total > 0 ? ((total - row.qty * row.item.avg) / total) * 100 : null;
    },
    belowTarget(row) {
        const m = this.margin(row);
        return m !== null && m < row.item.target - 0.05;
    },
    get totalMargin() {
        const cost = this.filled.reduce((s, r) => s + r.qty * (r.item.avg ?? 0), 0);
        return this.total > 0 ? ((this.total - cost) / this.total) * 100 : 0;
    },
    get lowCount() {
        return this.filled.filter((r) => this.belowTarget(r)).length;
    },
    costChange(row) {
        return mode === 'purchase' && row.item?.cost ? ((row.price - row.item.cost) / row.item.cost) * 100 : 0;
    },
    pct: (n) => `${n < 0 ? '−' : ''}${Math.abs(n).toFixed(1).replace('.', ',')}%`,
});
