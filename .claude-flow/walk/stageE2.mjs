import { launch, cleanup, row, sleep, RUN } from './lib.mjs';
import { B, sAudit, mailLog, linksFor } from './common.mjs';
const EM = `walker-${RUN}@external.test`, PW1 = `Walker-Pass-${RUN}!x`, PW2 = `Walker-New-${RUN}!y`;
const page = await launch();
const count = () => (mailLog().match(new RegExp('To: .*' + EM.replace('.', '\\.'), 'g')) || []).length;
try {
    await page.clearCookies();
    await row(page, 'F-19', { role: 'guest', url: '/register', expected: 'register walker-r1@external.test with a backup email: lands on the verify-email notice' }, async (ctx) => {
        await page.goto(B + '/register'); await page.type('#name', 'Walk Test'); await page.type('#email', EM); await page.type('#backup_email', `walker-${RUN}-backup@example.org`); await page.type('#password', PW1); await page.type('#password_confirmation', PW1);
        await page.click('form button.btn-primary'); await page.waitFor(`location.pathname!=='/register'`, 8000); await sleep(600);
        const p = await page.path(); if (p !== '/email/verify') ctx.fail('landed on ' + p + ' instead of /email/verify; errors: ' + (await page.ev(`[...document.querySelectorAll('[role=alert]')].map(e=>e.innerText).join(' / ')`)), 'Developer');
    });
    await row(page, 'S-17', { role: 'walker (unverified)', url: '/email/verify', mockup: '-', expected: 'Verify email notice: heading, resend control, logout, landmarks, focus rings, fonts' }, async (ctx) => { await page.goto(B + '/email/verify'); await sAudit(page, ctx); });
    await row(page, 'F-20', { role: 'walker', url: '/email/verify', expected: 'Resend verification email: status message shown and a second verification mail for walker-r1@external.test appears in storage/logs/laravel.log' }, async (ctx) => {
        await page.goto(B + '/email/verify'); const before = count();
        const btn = await page.ev(`[...document.querySelectorAll('button')].map(b=>b.innerText.trim()).find(t=>/resend/i.test(t))`); ctx.note('resend button text: "' + btn + '" (WALK-ROWS names it "Resend verification email")');
        await page.clickText('button', btn); await sleep(1200);
        if (!/new verification link has been sent|link-sent|sent/i.test(await page.text())) ctx.fail('no status message after resend');
        const after = count(); ctx.note(`mails to walker in log: ${before} -> ${after}`); if (after <= before) ctx.fail('no second verification mail in storage/logs/laravel.log', 'Developer');
    });
    await row(page, 'F-21', { role: 'walker', url: 'newest verification link from storage/logs/laravel.log', expected: 'opening the newest verification link verifies the email and lands in the portal' }, async (ctx) => {
        const links = linksFor(/http:\/\/127\.0\.0\.1:8000\/email\/verify\/\d+\/[0-9a-f]+\?[^\s"'<>]+/g); const link = links[links.length - 1];
        if (!link) { ctx.fail('no verification link in storage/logs/laravel.log', 'Developer'); return; }
        await page.goto(link); await sleep(600); const p = await page.path(); ctx.note('landed on ' + p);
        const t = await page.text(); if (p.startsWith('/email/verify')) ctx.fail('still on the verify notice after opening the link', 'Developer');
        else if (/403|Forbidden/i.test(t)) ctx.fail('lands on a 403 page: /dashboard aborts 403 for a user whose session has no active role (new external users get none)', 'Developer');
    });
    await page.clearCookies();
    await row(page, 'F-22', { role: 'guest', url: '/forgot-password', expected: 'forgot password for walker-r1@external.test: status message shown' }, async (ctx) => {
        await page.goto(B + '/forgot-password'); await page.type('#email', EM); await page.click('form button.btn-primary'); await sleep(1500);
        const alert = await page.ev(`document.querySelector('[role=status]')?.innerText ?? ''`); if (!alert.trim()) ctx.fail('no status message after requesting a reset link'); else ctx.note('status: ' + alert);
    });
    const rl = linksFor(/http:\/\/127\.0\.0\.1:8000\/reset-password\/[A-Za-z0-9]+\?[^\s"'<>]+/g); const reset = rl[rl.length - 1];
    await row(page, 'S-16', { role: 'guest', url: reset ? reset.replace(/\?.*/, '?email=…') : '/reset-password/{token}', mockup: '-', expected: 'Reset password page: labelled fields, one h1, landmarks, focus rings, fonts' }, async (ctx) => {
        if (!reset) { ctx.fail('no reset link in storage/logs/laravel.log', 'Developer'); return; } await page.goto(reset); await sAudit(page, ctx); });
    await row(page, 'F-23', { role: 'guest', url: reset ? 'reset link from log, then /login' : '', expected: 'open the reset link, set a new password, log in with it: login succeeds' }, async (ctx) => {
        if (!reset) { ctx.fail('blocked by F-22: no reset link', 'Developer'); return; }
        await page.goto(reset); await page.type('#password', PW2); await page.type('#pc', PW2); await page.click('form button.btn-primary'); await page.waitFor(`location.pathname==='/login'`, 8000); await sleep(500);
        if ((await page.path()) !== '/login') { ctx.fail('did not return to /login after reset: ' + (await page.path()) + ' ' + (await page.ev(`[...document.querySelectorAll('[role=alert]')].map(e=>e.innerText).join(' / ')`)), 'Developer'); return; }
        await page.type('#email', EM); await page.type('#password', PW2); await page.click('form button.btn-primary'); await page.waitFor(`location.pathname!=='/login'`, 8000); await sleep(600);
        const p = await page.path(); if (p === '/login') ctx.fail('login with the new password failed', 'Developer'); else ctx.note('after login: ' + p);
    });
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
