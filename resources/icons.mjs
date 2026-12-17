// Salin ikon Lucide yang dipakai ke satu berkas PHP: `npm run icons`.
import { readFileSync, writeFileSync } from 'node:fs';

const names = `layout-dashboard receipt-text shopping-cart package truck wallet database chart-column settings
panel-left menu bell chevron-down chevron-right chevron-left chevrons-up-down arrow-up arrow-down arrow-up-right arrow-down-right arrow-left arrow-right
search x plus trash-2 copy pencil ellipsis printer download file-text eye eye-off check circle-check circle-alert triangle-alert info
log-out user key-round building-2 users history calculator arrow-left-right clipboard-check hand-coins percent calendar sliders-horizontal
lock rotate-ccw loader-circle inbox map-pin phone image save banknote coins trending-up package-check package-plus send refresh-cw boxes clock-alert list-checks tag store ban`.split(/\s+/);

const out = names.map((n) => {
    const svg = readFileSync(`node_modules/lucide-static/icons/${n}.svg`, 'utf8');
    const body = svg.replace(/<!--[\s\S]*?-->/g, '').replace(/^[\s\S]*?<svg[\s\S]*?>/, '').replace('</svg>', '').replace(/\s+/g, ' ').replace(/ \/>/g, '/>').trim();
    return `    '${n}' => '${body}',`;
});
writeFileSync('app/Modules/Core/Support/icons.php', `<?php\n\n// Dibuat oleh resources/icons.mjs dari lucide-static (lisensi ISC).\nreturn [\n${out.join('\n')}\n];\n`);
console.log(`${names.length} ikon`);
