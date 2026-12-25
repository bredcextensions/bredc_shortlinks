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
            qr.addEventListener('click', () => {
                if (!image.querySelector('canvas')) {
                    const code = qrcode(0, 'M');
                    code.addData(new URL(field.value).href);
                    code.make();
                    const size = code.getModuleCount();
                    const canvas = document.createElement('canvas');
                    const scale = 8;
                    canvas.width = canvas.height = (size + 8) * scale;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#fff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.fillStyle = '#000';
                    for (let y = 0; y < size; y++) {
                        for (let x = 0; x < size; x++) {
                            if (code.isDark(y, x)) {
                                ctx.fillRect((x + 4) * scale, (y + 4) * scale, scale, scale);
                            }
                        }
                    }
                    image.prepend(canvas);
                    image.querySelector('a').href = canvas.toDataURL('image/png');
                }
                image.hidden = !image.hidden;
                qr.setAttribute('aria-expanded', String(!image.hidden));
            });
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
    else init();
})();
