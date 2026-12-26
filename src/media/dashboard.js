/* Copyright (C) 2026 BREDC | SPDX-License-Identifier: GPL-2.0-or-later */
(() => {
    'use strict';
    function init() {
        const all = document.querySelector('.bsl [data-bsl-all]');
        if (all) {
            const selected = [...document.querySelectorAll('.bsl input[form="bsl-batch"]')];
            const count = document.querySelector('.bsl [data-bsl-count]');
            const refresh = () => {
                const n = selected.filter(el => el.checked).length;
                count.textContent = n + ' / ' + selected.length;
                all.indeterminate = n > 0 && n < selected.length;
                all.checked = n > 0 && n === selected.length;
                all.disabled = !selected.length;
            };
            all.addEventListener('change', () => {
                selected.forEach(el => { el.checked = all.checked; });
                refresh();
            });
            selected.forEach(el => el.addEventListener('change', refresh));
            refresh();
        }
        const review = document.querySelector('.bsl [data-bsl-review]');
        if (review && review.showPopover) {
            review.showPopover();
            const url = new URL(location.href);
            url.searchParams.delete('bsl_review');
            history.replaceState(history.state, '', url);
        }
        for (const field of document.querySelectorAll('.bsl [data-url]')) {
            const card = field.closest('article');
            const copy = card.querySelector('[data-copy]');
            const qr = card.querySelector('[data-qr]');
            const status = card.querySelector('[role=status]');
            const image = card.querySelector('[data-image]');
            if (!copy || !qr || !image || !status) continue;
            copy.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(field.value);
                    status.textContent = copy.dataset.ok;
                } catch {
                    field.select();
                    status.textContent = copy.dataset.fail;
                }
            });
    
            qr.hidden = typeof qrcode !== 'function';
            image.addEventListener('keydown', event => {
                if (event.key !== 'Escape') return;
                event.preventDefault();
                image.hidden = true;
                qr.setAttribute('aria-expanded', 'false');
                qr.focus();
            });
            qr.addEventListener('click', () => {
                if (!image.querySelector('canvas')) {
                    const code = qrcode(0, 'M');
                    code.addData(new URL(field.value).href);
                    code.make();
                    const size = code.getModuleCount();
                    const canvas = document.createElement('canvas');
                    const select = image.querySelector('[data-size]');
                    const modules = size + 8;
                    const dots = [];
                    for (let y = 0; y < size; y++) {
                        for (let x = 0; x < size; x++) {
                            if (code.isDark(y, x)) dots.push([x + 4, y + 4]);
                        }
                    }
                    const path = dots.map(([x, y]) => `M${x} ${y}h1v1h-1z`).join('');
                    const draw = () => {
                        const px = Number(select.value);
                        if (![256, 512, 1024].includes(px)) return;
                        const scale = Math.floor(px / modules);
                        const offset = Math.floor((px - modules * scale) / 2);
                        canvas.width = canvas.height = px;
                        const ctx = canvas.getContext('2d');
                        ctx.fillStyle = '#fff';
                        ctx.fillRect(0, 0, px, px);
                        ctx.fillStyle = '#000';
                        for (const [x, y] of dots) ctx.fillRect(offset + x * scale, offset + y * scale, scale, scale);
                        image.querySelector('a[download$=".png"]').href = canvas.toDataURL('image/png');
                        const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${px}" height="${px}" viewBox="0 0 ${modules} ${modules}" shape-rendering="crispEdges"><rect width="100%" height="100%" fill="white"/><path d="${path}"/></svg>`;
                        image.querySelector('[data-svg]').href = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
                    };
                    canvas.setAttribute('role', 'img');
                    canvas.setAttribute('aria-label', qr.textContent.trim() + ' · ' + field.value);
                    image.prepend(canvas);
                    select.addEventListener('change', draw);
                    draw();
                }
                image.hidden = !image.hidden;
                qr.setAttribute('aria-expanded', String(!image.hidden));
                if (!image.hidden) image.querySelector('[data-size]').focus();
            });
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
    else init();
})();
