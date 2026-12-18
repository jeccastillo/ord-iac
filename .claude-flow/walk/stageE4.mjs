import { launch, cleanup, row, sleep } from './lib.mjs';
import { B } from './common.mjs';
throw new Error('Obsolete status-only replay cannot prove the actions in this run; use a fresh end-to-end walk.');
const page = await launch();
const cases = [['F-16', 2, 'Sample manuscript: submitted', /Returned for formatting/i, 'desk decision return_for_formatting on "Sample manuscript: submitted": status returned_for_formatting'], ['F-17', 3, 'Sample manuscript: under_desk_review', /Desk rejected/i, 'desk decision desk_reject on "Sample manuscript: under_desk_review": status desk_rejected'], ['F-18', 7, 'Sample manuscript: under_review', /Accepted/i, 'EIC decides accept on "Sample manuscript: under_review": status accepted']];
try {
    await page.login('eic@example.test');
    for (const [id, ms, title, re, exp] of cases)
        await row(page, id, { role: 'eic', url: `/eic/manuscripts/${ms}`, expected: exp + ' (action clicked in the previous run; that run read the badge before the Inertia re-render, so this row reloads the desk page and reads the persisted status)' }, async (ctx) => {
            await page.goto(`${B}/eic/manuscripts/${ms}`); const h = await page.ev(`document.querySelector('h2')?.innerText`); const b = await page.ev(`document.querySelector('header span.inline-flex')?.innerText`);
            ctx.note(`${h}: status badge "${b}"`); if (h !== title || !re.test(b)) ctx.fail(`status is "${b}"`, 'Developer'); });
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
