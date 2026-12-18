import { A11Y, keyboardAudit } from './lib.mjs';
export const B = 'http://127.0.0.1:8000';
export async function sAudit(page, ctx) {
    const a = await page.ev(A11Y); a.forEach((m) => ctx.fail('a11y: ' + m));
    const k = await keyboardAudit(page);
    if (k.reached < k.total) ctx.fail(`keyboard: reached ${k.reached} of ${k.total} focusable controls`);
    if (k.noRing.length) ctx.fail('keyboard: no visible focus ring on ' + k.noRing.slice(0, 5).join(', '));
}
import { FIX, TITLE, sleep } from './lib.mjs';
export const fixture = (n) => `${FIX}/${n}`;
export async function fillDetails(page) {
    if (!(await page.ev(`document.querySelector('#title').value`))) await page.type('#title', TITLE);
    await page.type('#abstract', 'Walk abstract: internships and industry-partnered projects relate to graduate employability in computing programs.');
    await page.type('#kw', 'walk'); await page.press('Enter', 'Enter', 13); await sleep(100);
    await page.type('#kw', 'employability'); await page.press('Enter', 'Enter', 13); await sleep(100);
    const area = await page.ev(`[...document.querySelectorAll('#area option')].find(o=>!o.disabled)?.value`);
    await page.select('#area', area); await page.select('#atype', 'original_research');
}
export const step = (page) => page.ev(`['1','2','3'].find(n=>document.querySelector('[data-testid="wizard-step-'+n+'"]'))`);
export const focusOnPanel = (page) => page.ev(`document.activeElement?.getAttribute('data-testid')`);
export const noArea = (page) => page.ev(`![...document.querySelectorAll('#area option')].some(o=>!o.disabled)`);

import fs from 'node:fs';
import { PH } from './lib.mjs';
export async function mobile(page, ctx, id) { const w = await page.shotW(`${PH}/screens/${id}-390.png`, 390); if (w > 391) ctx.fail('390px layout overflows horizontally (scrollWidth ' + w + ')'); await page.goto(await page.ev('location.href')); }
export const mailLog = () => { try { return fs.readFileSync('C:/xampp8/htdocs/ord-portal/storage/logs/laravel.log', 'utf8').replace(/=\r?\n/g, '').replace(/=3D/g, '=').replace(/&amp;/g, '&'); } catch { return ''; } };
export const linksFor = (re) => [...mailLog().matchAll(re)].map((m) => m[0]);
