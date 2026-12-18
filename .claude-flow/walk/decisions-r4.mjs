import { launch, cleanup, row, sleep } from './lib.mjs';
import { B, sAudit } from './common.mjs';
const page = await launch();
const hrefOf = (t) => page.ev(`[...document.querySelectorAll('a[href*="/eic/manuscripts/"]')].find(a=>a.closest('tr')?.innerText.includes(${JSON.stringify(t)}))?.getAttribute('href')`);
const badge = () => page.ev(`document.querySelector('header span.inline-flex')?.innerText ?? ''`);
try {
    await page.login('eic@example.test');
    await page.goto(B + '/eic'); const subm = await hrefOf('Sample manuscript: submitted'); const ud = await hrefOf('Sample manuscript: under_desk_review'); const ur = await hrefOf('Sample manuscript: under_review');
    await row(page, 'S-13', { role: 'eic', url: '/eic', mockup: '-', expected: 'EIC queue: metrics, table with captions, one h1, landmarks, focus rings, fonts' }, async (ctx) => { await page.goto(B + '/eic'); await sAudit(page, ctx); });
    await row(page, 'F-16', { role: 'eic', url: subm, expected: 'desk decision return_for_formatting on "Sample manuscript: submitted": status returned_for_formatting' }, async (ctx) => {
        await page.goto(B + subm); await page.clickText('button', 'Return for formatting'); await sleep(1200); const b = await badge(); ctx.note('status badge: ' + b); if (!/Returned for formatting/i.test(b)) ctx.fail('status is "' + b + '"', 'Developer'); });
    await row(page, 'F-17', { role: 'eic', url: ud, expected: 'desk decision desk_reject on "Sample manuscript: under_desk_review": status desk_rejected' }, async (ctx) => {
        await page.goto(B + ud); await page.clickText('button', 'Desk reject'); await sleep(1200); const b = await badge(); ctx.note('status badge: ' + b); if (!/Desk rejected/i.test(b)) ctx.fail('status is "' + b + '"', 'Developer'); });
    await row(page, 'F-18', { role: 'eic', url: ur, expected: 'EIC decides accept on "Sample manuscript: under_review": status accepted' }, async (ctx) => {
        await page.goto(B + ur); await page.click('input[name=decision][value=accept]'); await page.clickText('button', 'Release decision'); await sleep(1500); const b = await badge(); ctx.note('status badge: ' + b); if (!/Accepted/i.test(b)) ctx.fail('status is "' + b + '"', 'Developer'); });
} finally { cleanup(); setTimeout(() => process.exit(0), 2500); }
