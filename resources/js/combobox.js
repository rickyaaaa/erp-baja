import { formatNumber } from './format';

const cache = {};
export const source = (name) => (cache[name] ??= JSON.parse(document.querySelector(`script[data-source="${name}"]`)?.textContent ?? '[]'));

let uid = 0;

/** Pencarian pilihan dengan keyboard. Opsi: {id, label, hint, aside}. */
export default ({ name, value = null, exclude = null }) => ({
    id: `cb-${++uid}`,
    open: false,
    query: '',
    active: 0,
    value,

    init() {
        this.sync();
        this.$watch('value', () => this.sync());
    },
    get options() {
        return source(name);
    },
    /** Keterangan di kanan: teks tetap, atau stok di cabang yang sedang dipilih. */
    aside: (o) => (o.stocks ? `Stok ${formatNumber(o.stocks[Alpine.store('branch')] ?? 0)}` : o.aside),
    get selected() {
        return this.options.find((o) => o.id === this.value) ?? null;
    },
    get results() {
        const words = this.typed ? this.query.toLowerCase().split(/\s+/).filter(Boolean) : [];
        return this.options
            .filter((o) => words.every((w) => `${o.label} ${o.hint ?? ''}`.toLowerCase().includes(w)))
            .slice(0, 50);
    },
    typed: false,

    sync() {
        this.query = this.selected ? [this.selected.label, this.selected.short].filter(Boolean).join(' · ') : '';
        this.typed = false;
    },
    show() {
        if (this.open) return;
        this.open = true;
        this.active = Math.max(0, this.results.findIndex((o) => o.id === this.value));
        this.$refs.list.showPopover();
        this.place();
        this.follow = () => this.place();
        addEventListener('scroll', this.follow, { capture: true, passive: true });
        addEventListener('resize', this.follow);
    },
    hide() {
        if (!this.open) return;
        this.open = false;
        if (this.$refs.list?.matches(':popover-open')) this.$refs.list.hidePopover();
        removeEventListener('scroll', this.follow, { capture: true });
        removeEventListener('resize', this.follow);
        this.sync();
    },
    place() {
        const r = this.$refs.input.getBoundingClientRect();
        const width = Math.min(Math.max(r.width, 380), document.documentElement.clientWidth - 16);
        const up = r.bottom > innerHeight * 0.65;
        Object.assign(this.$refs.list.style, {
            width: `${width}px`,
            left: `${Math.max(8, Math.min(r.left, document.documentElement.clientWidth - width - 8))}px`,
            top: up ? 'auto' : `${r.bottom + 4}px`,
            bottom: up ? `${innerHeight - r.top + 4}px` : 'auto',
        });
    },
    type() {
        this.typed = true;
        this.active = 0;
        this.show();
    },
    move(step) {
        if (!this.open) return this.show();
        const total = this.results.length;
        if (!total) return;
        this.active = (this.active + step + total) % total;
        this.$nextTick(() => this.$refs.list.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' }));
    },
    enter(e) {
        if (!this.open) return;
        e.preventDefault();
        e.stopPropagation();
        if (this.results[this.active]) this.choose(this.results[this.active]);
    },
    choose(option) {
        this.value = option.id;
        this.hide();
        this.sync();
        this.$dispatch('choose', option);
    },
    destroy() {
        this.hide();
    },
});
