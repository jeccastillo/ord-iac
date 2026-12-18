import { launch, cleanup, row, sleep } from './lib.mjs';
import { B, sAudit } from './common.mjs';
const page = await launch();
try {
    await page.clearCookies();
    await row(page, 'S-04', { role: 'guest', url: '/login', mockup: 'image6', expected: 'Login screen matches mockup 1.4, labelled fields, one h1, landmarks, keyboard focus ring, fonts' }, async (ctx) => {
        await page.goto(B + '/login'); await sAudit(page, ctx);
    });
    await row(page, 'F-01', { role: 'guest', url: '/login', expected: 'wrong author password shows inline error and stays on /login; six wrong passwords for language_editor show throttle message' }, async (ctx) => {
        await page.goto(B + '/login'); await page.type('#email', 'author@example.test'); await page.type('#password', 'wrong-password'); await page.click('form button.btn-primary'); await sleep(900);
        const p = await page.path(); const t = await page.text();
        if (p !== '/login') ctx.fail('left /login after wrong password: ' + p);
        if (!(await page.ev(`!!document.querySelector('[role=alert]')`))) ctx.fail('no inline error (role=alert) after wrong password');
        ctx.note('inline error text: ' + (await page.ev(`document.querySelector('[role=alert]')?.innerText`)));
        let last = '';
        for (let i = 0; i < 7; i++) { await page.goto(B + '/login'); await page.type('#email', 'language_editor@example.test'); await page.type('#password', 'bad' + i); await page.click('form button.btn-primary'); await sleep(700); last = await page.ev(`document.querySelector('[role=alert]')?.innerText ?? ''`); if (/too many|throttl|try again in/i.test(last)) { ctx.note(`throttle message after attempt ${i + 1}: ${last}`); break; } }
        if (!/too many|throttl|try again in|seconds/i.test(last)) ctx.fail('no throttle message after repeated wrong passwords; last alert: ' + last, 'Developer');
    });
    await row(page, 'F-02', { role: 'author', url: '/login', expected: 'author@example.test logs in and lands on /author' }, async (ctx) => {
        await page.clearCookies(); await page.login('author@example.test'); const p = await page.path(); if (p !== '/author') ctx.fail('landed on ' + p, 'Developer');
    });
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
