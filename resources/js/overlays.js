import { send } from './forms';

// Modal, drawer, menu, konfirmasi, dan toast memakai elemen native
// (<dialog> dan popover) sehingga fokus terkunci dan Esc bekerja tanpa pustaka.

const $ = (id) => document.getElementById(id);

export function toast(message, variant = 'success') {
    const host = $('toasts');
    const template = $('toast-template');
    if (!host || !template) return;
    const item = template.content.firstElementChild.cloneNode(true);
    item.querySelector('[data-message]').textContent = message;
    item.querySelectorAll('[data-variant]').forEach((icon) => icon.toggleAttribute('hidden', icon.dataset.variant !== variant));
    host.append(item);
    // Naik ke top layer supaya tetap terlihat di atas dialog.
    if (host.matches(':popover-open')) host.hidePopover();
    host.showPopover();
    const close = () => {
        item.remove();
        if (!host.childElementCount && host.matches(':popover-open')) host.hidePopover();
    };
    item.querySelector('button').addEventListener('click', close);
    setTimeout(close, 5000);
}

document.addEventListener('DOMContentLoaded', () => {
    const message = $('toasts')?.dataset.flash;
    if (message) toast(message);
    const auto = document.querySelector('dialog[data-auto-open]');
    auto?.showModal();
});

/* ---------- Drawer berisi potongan halaman dari server ---------- */
let request = 0;
export async function openDrawer(url) {
    const drawer = $('drawer');
    const body = drawer.querySelector('[data-drawer-body]');
    const current = ++request;
    body.innerHTML = $('drawer-skeleton').innerHTML;
    if (!drawer.open) drawer.showModal();
    try {
        const response = await fetch(url, { headers: { 'X-Panel': '1', Accept: 'text/html' } });
        if (current !== request) return;
        if (response.redirected && new URL(response.url).pathname === '/masuk') return location.reload();
        if (!response.ok) throw new Error(String(response.status));
        body.innerHTML = await response.text();
        (body.querySelector('[autofocus]') ?? body.querySelector('[data-close]'))?.focus();
    } catch (error) {
        if (current !== request) return;
        body.innerHTML = $('drawer-error').innerHTML;
        body.querySelector('[data-text]').textContent = error.message === '403'
            ? 'Peran Anda tidak memiliki akses ke data ini.'
            : 'Data gagal dimuat. Periksa koneksi lalu coba lagi.';
    }
}

/* ---------- Konfirmasi ---------- */
let pending = null;

document.addEventListener('click', (e) => {
    const plain = !(e.metaKey || e.ctrlKey || e.shiftKey || e.button);

    const drawerLink = e.target.closest('[data-drawer]');
    if (drawerLink && plain) {
        e.preventDefault();
        closeMenus();
        return openDrawer(drawerLink.href);
    }

    const opener = e.target.closest('[data-open]');
    if (opener) {
        closeMenus();
        return $(opener.dataset.open)?.showModal();
    }

    if (e.target.closest('[data-close]')) return e.target.closest('dialog')?.close();

    const ask = e.target.closest('[data-confirm]');
    if (ask) {
        pending = ask;
        closeMenus();
        const dialog = $('confirm');
        dialog.querySelector('[data-title]').textContent = ask.dataset.confirm;
        dialog.querySelector('[data-text]').textContent = ask.dataset.confirmText ?? '';
        const ok = dialog.querySelector('[data-ok]');
        ok.textContent = ask.dataset.confirmLabel ?? 'Lanjutkan';
        ok.className = `btn ${ask.dataset.confirmDanger === undefined ? 'btn-primary' : 'btn-danger'}`;
        return dialog.showModal();
    }

    if (e.target.closest('#confirm [data-ok]')) {
        // Dialog tetap terbuka sampai server menjawab supaya aksinya tidak terkirim dua kali
        const ok = e.target.closest('[data-ok]');
        send(pending.dataset.confirmAction, { button: ok }).then((done) => {
            if (!done) $('confirm').close();
        });
        return;
    }

    // Klik latar menutup dialog
    if (e.target instanceof HTMLDialogElement && e.target.open) {
        const box = e.target.getBoundingClientRect();
        const inside = e.clientX >= box.left && e.clientX <= box.right && e.clientY >= box.top && e.clientY <= box.bottom;
        if (!inside) e.target.close();
    }
});

/* ---------- Menu popover: posisi & keyboard ---------- */
const closeMenus = () => document.querySelectorAll('.menu:popover-open').forEach((m) => m.hidePopover());

document.addEventListener('beforetoggle', (e) => {
    const menu = e.target;
    if (!(menu instanceof HTMLElement) || !menu.classList.contains('menu') || e.newState !== 'open') return;
    const button = [...document.querySelectorAll(`[popovertarget="${menu.id}"]`)].find((b) => b.offsetParent !== null);
    if (!button) return;
    const r = button.getBoundingClientRect();
    const width = document.documentElement.clientWidth;
    const side = menu.dataset.side;
    Object.assign(menu.style, { left: 'auto', right: 'auto', top: 'auto', bottom: 'auto' });
    if (side === 'right') {
        menu.style.left = `${r.right + 8}px`;
        menu.style.top = `${r.top}px`;
        return;
    }
    if (side === 'start') menu.style.left = `${Math.max(8, r.left)}px`;
    else menu.style.right = `${Math.max(8, width - r.right)}px`;
    if (r.bottom > innerHeight * 0.68) menu.style.bottom = `${innerHeight - r.top + 4}px`;
    else menu.style.top = `${r.bottom + 4}px`;
}, true);

document.addEventListener('toggle', (e) => {
    if (e.target.classList?.contains('menu') && e.newState === 'open') e.target.querySelector('.menu-item')?.focus({ preventScroll: true });
}, true);

document.addEventListener('keydown', (e) => {
    const menu = document.activeElement?.closest?.('.menu:popover-open');
    if (!menu || !['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(e.key)) return;
    e.preventDefault();
    const items = [...menu.querySelectorAll('.menu-item')];
    const at = items.indexOf(document.activeElement);
    const next = { ArrowDown: at + 1, ArrowUp: at - 1, Home: 0, End: items.length - 1 }[e.key];
    items.at(next % items.length)?.focus();
});

addEventListener('scroll', (e) => {
    if (!(e.target instanceof HTMLElement && e.target.closest('.menu'))) closeMenus();
}, { capture: true, passive: true });

window.toast = toast;
