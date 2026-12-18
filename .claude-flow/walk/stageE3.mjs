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
    await row(page, 'F-30', { role: 'eic', url: '/notifications', expected: 'notifications as eic: list renders, unread count clears, pagination link works' }, async (ctx) => {
        await page.goto(B + '/eic'); const u0 = await page.ev(`document.querySelector('aside nav a[href="/notifications"] span.rounded-full')?.innerText ?? '0'`);
        await page.goto(B + '/notifications'); const n = await page.ev(`document.querySelectorAll('main ul li').length`); const empty = /all caught up/.test(await page.text()); ctx.note(`unread badge before: ${u0}; list items: ${empty ? 0 : n}`);
        const u1 = await page.ev(`document.querySelector('aside nav a[href="/notifications"] span.rounded-full')?.innerText ?? '0'`); ctx.note('unread after visiting on same response: ' + u1); if (!/^\d+$/.test(u0) || !/^\d+$/.test(u1)) ctx.fail('Unread badge is not numeric; cannot verify clearing');
        if (empty) ctx.fail('eic has no notifications in the database, so rendering of items, clearing of the unread count and pagination cannot be observed (needs seeded notifications, more than 20 for pagination)', 'Developer');
        else { if (Number(u0) < 1) ctx.fail('No unread notifications before visit; clearing cannot be verified', 'Developer'); if (Number(u1) > 0) ctx.fail('unread count did not clear'); const href=await page.ev(`document.querySelector('nav[aria-label=Pagination] a[href*="page=2"]')?.getAttribute('href')`); if (!href) ctx.fail('no page 2 notification link', 'Developer'); else { await page.click('nav[aria-label=Pagination] a[href*="page=2"]'); if (!(await page.waitFor(`location.search.includes('page=2')`,6000))) ctx.fail('Notification pagination did not navigate to page 2'); } }
    });
    await page.clearCookies(); await page.login('research_admin@example.test');
    await row(page, 'S-12', { role: 'research_admin', url: '/admin/users and /admin/activity', mockup: 'image21', expected: 'Users + activity log matches mockup 5.2, a11y on both pages, fonts' }, async (ctx) => {
        await page.goto(B + '/admin/activity'); await sAudit(page, ctx); await page.shot(`${(await import('./lib.mjs')).PH}/screens/S-12-activity.png`); await page.goto(B + '/admin/users'); await sAudit(page, ctx); ctx.note('S-12.png is /admin/users, S-12-activity.png is /admin/activity'); });
    await row(page, 'F-26', { role: 'research_admin', url: '/role/switch', expected: 'role switch as research_admin (also reviewer): active role label and dashboard change, switching back works' }, async (ctx) => {
        await page.goto(B + '/admin/users'); const lab = () => page.ev(`document.querySelector('#role-switch')?.selectedOptions?.[0]?.innerText ?? document.querySelector('#role-switch')?.innerText`);
        const l0 = await lab(); const opts = await page.ev(`[...document.querySelectorAll('#role-switch option')].map(o=>o.value+':'+o.innerText)`); ctx.note('label ' + l0 + '; options ' + JSON.stringify(opts));
        if (!opts.length) { ctx.fail('no role switcher select although the user holds two roles'); return; }
        await page.select('#role-switch', 'reviewer'); await sleep(1500); const l1 = await lab(); const p1 = await page.path(); const h1 = await page.ev(`document.querySelector('h1')?.innerText`); ctx.note(`after switch: label ${l1}, url ${p1}, h1 "${h1}"`);
        if (!/Reviewer/i.test(l1)) ctx.fail('label did not change to Reviewer'); const nav = await page.ev(`[...document.querySelectorAll('aside nav a')].map(a=>a.innerText.trim()).join(',')`); ctx.note('nav: ' + nav); if (/Users/.test(nav)) ctx.fail('sidebar still shows admin navigation after switching to reviewer');
        await page.select('#role-switch', 'research_admin'); await sleep(1500); const l2 = await lab(); ctx.note('after switching back: ' + l2); if (!/Admin/i.test(l2)) ctx.fail('switching back did not restore the admin role');
    });
    await row(page, 'F-29', { role: 'research_admin', url: '/admin/users', expected: 'admin users: filter q=author and role=author, then a pagination link: filters kept on every page' }, async (ctx) => {
        await page.goto(B + '/admin/users'); await page.type('#uq', 'author'); await page.click('form[role=search] button'); await page.waitFor(`location.search.includes('q=author')`, 6000); await sleep(400);
        await page.clickText('[role=group] button','Authors'); await page.waitFor(`location.search.includes('role=author')`,6000);
        if (!(await page.path()).includes('q=author') || !(await page.path()).includes('role=author')) ctx.fail('Search and role filters not both applied');
        const pg = await page.ev(`document.querySelector('nav[aria-label=Pagination] a[href*="page=2"]')?.getAttribute('href')`); if (!pg) ctx.fail('No second page for filtered authors; cannot verify filter retention', 'Developer'); else { await page.click('nav[aria-label=Pagination] a[href*="page=2"]'); await page.waitFor(`location.search.includes('page=2')`,6000); const u=await page.path(); if (!u.includes('q=author') || !u.includes('role=author') || !u.includes('page=2')) ctx.fail('Pagination lost filters: '+u); }
    });
    await row(page, 'F-27', { role: 'research_admin', url: '/logout', expected: 'logout lands on a public page; /author then redirects to /login' }, async (ctx) => {
        await page.goto(B + '/admin/users'); await page.clickText('button', 'Log out'); await page.waitFor(`!location.pathname.startsWith('/admin')`, 8000); await sleep(800);
        const p = await page.path(); ctx.note('after logout: ' + p); if (/^\/(admin|author|eic|reviewer)/.test(p)) ctx.fail('did not leave the portal: ' + p, 'Developer');
        await page.goto(B + '/author'); const p2 = await page.path(); if (p2 !== '/login') ctx.fail('/author did not redirect to /login: ' + p2, 'Developer'); });
    await page.login('reviewer@example.test');
    await row(page, 'S-19', { role: 'reviewer', url: '/notifications', mockup: '-', expected: 'Notifications: items with unread marker/date, one h1, landmarks, focus rings, fonts' }, async (ctx) => { await page.goto(B + '/notifications'); await sAudit(page, ctx); });
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
