import Alpine from 'alpinejs';
import './overlays';
import './forms';
import { dataTable } from './table';
import combobox from './combobox';
import lineEditor from './line-editor';
import chart from './chart';
import { formatMoney, formatNumber, parseMoney, reformat } from './format';

Alpine.data('dataTable', dataTable);
Alpine.data('combobox', combobox);
Alpine.data('lineEditor', lineEditor);
Alpine.data('chart', chart);

Alpine.magic('rp', () => formatMoney);
Alpine.magic('num', () => formatNumber);

// x-money="path" : input Rupiah dua arah dengan pemisah ribuan.
Alpine.directive('money', (el, { expression }, { evaluate, evaluateLater, effect }) => {
    const read = evaluateLater(expression);
    effect(() => read((value) => {
        if (document.activeElement !== el || parseMoney(el.value) !== Number(value || 0)) {
            el.value = value ? formatNumber(value) : '';
        }
    }));
    el.addEventListener('input', () => evaluate(`${expression} = ${reformat(el)}`));
});

// Sidebar: status lipat disimpan per pengguna.
document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-toggle-rail]');
    if (!toggle) return;
    const rail = document.documentElement.classList.toggle('rail');
    localStorage.setItem(`rail:${document.body.dataset.user}`, rail ? '1' : '');
    toggle.setAttribute('aria-expanded', String(!rail));
});

Alpine.store('branch', '');
window.Alpine = Alpine;
Alpine.start();
