const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

export const formatNumber = (value) => number.format(Number(value) || 0);

export const formatMoney = (value) => {
    const n = Math.round(Number(value) || 0);
    return `${n < 0 ? '−' : ''}Rp\u00A0${number.format(Math.abs(n))}`;
};

export const formatShort = (value) => {
    const abs = Math.abs(value);
    const sign = value < 0 ? '−' : '';
    if (abs >= 1e9) return `${sign}Rp\u00A0${number.format(abs / 1e9)}\u00A0M`;
    if (abs >= 1e6) return `${sign}Rp\u00A0${number.format(abs / 1e6)}\u00A0jt`;
    return `${sign}Rp\u00A0${number.format(abs)}`;
};

export const parseMoney = (text) => Number(String(text).replace(/\D/g, '')) || 0;

/** Format ulang input sambil menjaga posisi kursor dihitung dari kanan. */
export function reformat(el) {
    const fromRight = el.value.slice(el.selectionEnd ?? el.value.length).replace(/\D/g, '').length;
    const value = parseMoney(el.value);
    el.value = value ? formatNumber(value) : '';
    let caret = el.value.length;
    for (let digits = 0; caret > 0 && digits < fromRight; caret--) {
        if (/\d/.test(el.value[caret - 1])) digits++;
    }
    el.setSelectionRange?.(caret, caret);
    return value;
}
