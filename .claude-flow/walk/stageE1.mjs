import { launch, cleanup, row, sleep } from './lib.mjs';
import { B, sAudit, mobile } from './common.mjs';
const page = await launch();
const slugs = ['about-us', 'research-activities', 'article-submission', 'project-submission', 'vision-mission', 'our-team', 'research-playbook', 'journal-access', 'book-of-abstracts'];
try {
    await page.clearCookies();
    await row(page, 'S-01', { role: 'guest', url: '/', mockup: 'image3', expected: 'Home matches mockup 1.1 at 1440 and is usable at 390; serif titles; a11y; fonts incl. Source Serif 4' }, async (ctx) => { await page.goto(B + '/'); await sAudit(page, ctx); await mobile(page, ctx, 'S-01'); });
    await row(page, 'S-02', { role: 'guest', url: '/archive', mockup: 'image4', expected: 'Archive matches mockup 1.2 (search, tabs, year filter, issue cards, past issues) at 1440/390; a11y; fonts incl. Source Serif 4' }, async (ctx) => { await page.goto(B + '/archive'); await sAudit(page, ctx); await mobile(page, ctx, 'S-02'); });
    await row(page, 'S-03', { role: 'guest', url: '/articles/15', mockup: 'image5', expected: 'Article page matches mockup 1.3 (breadcrumb, serif title, authors, dates, abstract, keywords, citation, sidebar) at 1440/390; a11y; fonts incl. Source Serif 4' }, async (ctx) => { await page.goto(B + '/articles/15'); await sAudit(page, ctx); await mobile(page, ctx, 'S-03'); });
    await row(page, 'S-14', { role: 'guest', url: '/register', mockup: '-', expected: 'Register page: labelled fields, one h1, landmarks, focus rings, fonts' }, async (ctx) => { await page.goto(B + '/register'); await sAudit(page, ctx); });
    await row(page, 'S-15', { role: 'guest', url: '/forgot-password', mockup: '-', expected: 'Forgot password page: labelled field, one h1, landmarks, focus rings, fonts' }, async (ctx) => { await page.goto(B + '/forgot-password'); await sAudit(page, ctx); });
    await row(page, 'S-18', { role: 'guest', url: '/pages/about-us', mockup: '-', expected: 'CMS page: heading, public nav/footer, a11y at 1440 and 390, fonts' }, async (ctx) => { await page.goto(B + '/pages/about-us'); await sAudit(page, ctx); await mobile(page, ctx, 'S-18'); });
    await row(page, 'F-24', { role: 'guest', url: '/login, /auth/google/redirect, /auth/microsoft/redirect (port 8000)', expected: '/login shows no SSO buttons; both redirect URLs return 503 without a stack trace, never 500' }, async (ctx) => {
        await page.goto(B + '/login'); if (/Continue with iACADEMY/.test(await page.text())) ctx.fail('SSO buttons shown although SSO is not configured', 'Developer');
        for (const p of ['google', 'microsoft']) { const r = await fetch(`${B}/auth/${p}/redirect`, { redirect: 'manual' }); const body = await r.text();
            ctx.note(`${p}: HTTP ${r.status}`); if (r.status !== 503) ctx.fail(`${p} redirect returned ${r.status}, expected 503`, 'Developer'); if (/Stack trace|vendor\/laravel|#0 /.test(body)) ctx.fail(`${p} response exposes a stack trace`, 'Developer'); }
    });
    await row(page, 'F-28', { role: 'guest', url: '/archive?q=Sample', expected: 'archive search q=Sample: list filtered, URL carries q' }, async (ctx) => {
        await page.goto(B + '/archive'); await page.type('#q', 'Sample'); await page.click('form[role=search] button'); await page.waitFor(`location.search.includes('q=Sample')`, 6000); await sleep(400);
        if (!(await page.path()).includes('q=Sample')) ctx.fail('URL does not carry q'); const t = await page.text();
        const items = await page.ev(`document.querySelectorAll('section[aria-labelledby^=issue-] li').length`); ctx.note(`issue article rows after search: ${items}; page says: ${/No issues match/.test(t) ? 'No issues match your search' : 'results'}`);
        if (items === 0) ctx.fail('no issues/articles exist in the seed (published sample is not attached to an issue), so filtering cannot be observed', 'Developer');
        const titles=await page.ev(`[...document.querySelectorAll('section[aria-labelledby^=issue-] li')].map(x=>x.innerText)`); if (titles.some(x=>!/sample/i.test(x))) ctx.fail('Search results include a nonmatching article: '+JSON.stringify(titles),'Developer');
    });
    await row(page, 'F-31', { role: 'guest', url: '/pages/{9 slugs}', expected: 'all nine CMS slugs render a heading; screenshot shows the last (book-of-abstracts)' }, async (ctx) => {
        for (const s of slugs) { await page.goto(`${B}/pages/${s}`); const h = await page.ev(`document.querySelector('h1')?.innerText ?? ''`); const st = await page.ev(`document.title`); if (!h.trim()) ctx.fail(`/pages/${s} has no h1`, 'Developer'); else ctx.note(`${s}: "${h}"`); }
    });
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
