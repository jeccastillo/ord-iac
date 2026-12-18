// Re-walk (plan 02-09 Task 2): S-04..S-11 and F-01..F-15 on a freshly seeded database. DO NOT run before the Developer's reseed and run id r2.
// Headless Chrome over CDP, temp profile, local app only. No source or DB changes except app actions through the UI.
import fs from 'node:fs';
import { launch, cleanup, row, sleep, TITLE, RUN, PH, A11Y, setState, state } from './lib.mjs';
import { B, sAudit, fixture, fillDetails, step, focusOnPanel, noArea } from './common.mjs';
throw new Error('Obsolete resume script has hard-coded prior-run item IDs; use rewalk.mjs on fresh fixtures.');

if (RUN === 'r1') { console.log('run-id.txt still says r1: the Developer has not reseeded. Refusing to run.'); process.exit(2); }
const page = await launch();
const logins = [];
const loginSafe = async (email) => { const now = Date.now(); while (logins.filter((t) => now - t < 62000 && Date.now() - t < 62000).length >= 4) await sleep(3000); logins.push(Date.now()); await page.clearCookies(); await page.login(email); };
const badge = () => page.ev(`document.querySelector('header span.inline-flex')?.innerText ?? ''`);
const waitBadge = async (re, ms = 10000) => { const t = Date.now(); while (Date.now() - t < ms) { if (re.test(await badge())) return true; await sleep(250); } return false; };
const unread = () => page.ev(`Number(document.querySelector('aside nav a[href="/notifications"] span')?.innerText ?? 0)`);
const clickRadio = (sel) => page.ev(`document.querySelector(${JSON.stringify(sel)}).click()`);
const checkAttest = () => page.ev(`document.querySelectorAll('input[type=checkbox]').forEach(c=>{ if(!c.checked) c.click() })`);
let ms = '17', deskUrl = '/eic/manuscripts/17', assignUrl = '/reviewer/assignments/1';
const BL = 'blocked by F-07: walk manuscript missing';
try {
    // resumed run: rows up to S-10 already recorded; continues with F-11 after the dialog-handler crash
    await loginSafe('reviewer@example.test');
    await row(page, 'F-11', { role: 'reviewer', url: assignUrl ?? '/reviewer', expected: 'reviewer submits scores 1-5, comments, CONFIDENTIAL-MARKER, recommendation; accepts the confirm: assignment completed and form locked' }, async (ctx) => {
        if (!assignUrl) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + assignUrl);
        for (const [k, v] of [['originality', 4], ['methodology', 3], ['clarity', 5], ['literature', 4]]) await clickRadio(`input[name=${k}][value="${v}"]`);
        await page.type('#cta', 'Relevant and well written. VIS-reviewer-to-authors.'); await page.type('#ccf', 'CONFIDENTIAL-MARKER sound study.'); await clickRadio('input[name=recommendation][value=major_revisions]');
        await page.ev(`window.__confirmMsgs=[];window.confirm=(m)=>{window.__confirmMsgs.push(m);return true}`); await page.clickText('button', 'Submit review'); await sleep(2500); const cm = await page.ev(`window.__confirmMsgs`); ctx.note('confirm accepted (window.confirm stub): ' + JSON.stringify(cm)); if (cm.length !== 1) ctx.fail('confirm invoked ' + cm.length + ' times, expected 1');
        const t = await page.text(); if (!/submitted/i.test(t) || (await page.ev(`!!document.querySelector('button.btn-primary')?.innerText.includes('Submit review')`))) ctx.fail('form not locked / not shown as completed'); });
    await row(page, 'F-12', { role: 'reviewer', url: assignUrl ?? '/reviewer', expected: 'reviewer view shows VIS-everyone and VIS-reviewers; not VIS-confidential or VIS-staff; no author name or affiliation anywhere (text and page data)' }, async (ctx) => {
        if (!assignUrl) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + assignUrl); const t = await page.text(); const html = await page.ev(`document.documentElement.outerHTML`);
        for (const m of ['VIS-everyone', 'VIS-reviewers']) if (!t.includes(m)) ctx.fail(m + ' missing from the reviewer view', 'Developer');
        for (const m of ['VIS-confidential', 'VIS-staff']) if (html.includes(m)) ctx.fail(m + ' leaked to the reviewer (page text or inertia data)', 'Developer');
        for (const m of ['Author Demo', 'author@example.test']) if (html.includes(m)) ctx.fail('author identity "' + m + '" present in the reviewer page', 'Developer'); });
    // ---------------- eic decision ----------------
    await loginSafe('eic@example.test');
    await row(page, 'S-11', { role: 'eic', url: deskUrl ?? '/eic', mockup: 'image13', expected: 'EIC decision panel matches mockup 3.4 (reviews table, decision options, revision deadline, Release decision), a11y, fonts' }, async (ctx) => { if (!deskUrl) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + deskUrl); await sAudit(page, ctx);
        if (!(await page.ev(`!!document.querySelector('table')`))) ctx.fail('no reviews score table after the review was submitted'); });
    await row(page, 'F-13', { role: 'eic', url: deskUrl ?? '/eic', expected: 'EIC decides major_revisions with comments: status major_revisions; author bell count rises (checked at author login)' }, async (ctx) => {
        if (!deskUrl) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + deskUrl); await clickRadio('input[name=decision][value=major_revisions]'); await page.type('#dcm', 'Please address the reviewers comments.');
        const dl = await page.ev(`!!document.querySelector('input[type=date], #revision_deadline')`); if (dl) await page.ev(`const d=document.querySelector('input[type=date], #revision_deadline'); d.value='2027-02-01'; d.dispatchEvent(new Event('input',{bubbles:true}))`);
        await page.clickText('button', 'Release decision'); if (!(await waitBadge(/Major revisions/i))) ctx.fail('status is "' + (await badge()) + '" 10 s after the decision'); });
    // ---------------- author ----------------
    await loginSafe('author@example.test');
    await row(page, 'S-07', { role: 'author', url: ms ? '/author/manuscripts/' + ms : '/author', mockup: 'image9', expected: 'Author decision + revision page matches mockup 2.3 (banner with deadline, tracker, reviewer comments, upload card, history), a11y, fonts' }, async (ctx) => { if (!ms) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + '/author/manuscripts/' + ms); await sAudit(page, ctx); const u = await unread(); ctx.note('author notification badge: ' + u); if (u < 1) ctx.fail('author bell count did not rise after the decision (F-13)', 'Developer'); });
    await row(page, 'F-14', { role: 'author', url: ms ? '/author/manuscripts/' + ms + ' and /notifications' : '/author', expected: 'author view and /notifications: VIS-everyone present; VIS-reviewers, VIS-confidential, VIS-staff and CONFIDENTIAL-MARKER absent from page text and page data' }, async (ctx) => {
        if (!ms) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + '/author/manuscripts/' + ms); let html = await page.ev(`document.documentElement.outerHTML`); let t = await page.text(); if (!t.includes('VIS-everyone')) ctx.fail('VIS-everyone missing on the author page', 'Developer');
        await page.goto(B + '/notifications'); html += await page.ev(`document.documentElement.outerHTML`);
        for (const m of ['VIS-reviewers', 'VIS-confidential', 'VIS-staff', 'CONFIDENTIAL-MARKER']) if (html.includes(m)) ctx.fail(m + ' leaked to the author (page text or inertia data)', 'Developer'); });
    await row(page, 'F-15', { role: 'author', url: ms ? '/author/manuscripts/' + ms : '/author', expected: 'author uploads revision and response matrix: status revision_submitted' }, async (ctx) => {
        if (!ms) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + '/author/manuscripts/' + ms); if (!(await page.ev(`!!document.querySelector('#revision')`))) { ctx.fail('no revision upload form on the author page (canRevise false)', 'Developer'); return; }
        await page.upload('#revision', [fixture('revision.docx')]); await page.upload('#response_matrix', [fixture('response-matrix.docx')]); await page.clickText('button', 'Submit revision'); if (!(await waitBadge(/Revision submitted/i, 12000))) ctx.fail('status is "' + (await badge()) + '" after the revision upload'); });
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
