import { launch, cleanup, row, sleep, TITLE } from './lib.mjs';
import { B, sAudit } from './common.mjs';
const page = await launch();
const idOf = (title) => page.ev(`[...document.querySelectorAll('a[href*="/manuscripts/"]')].find(a=>a.closest('tr')?.innerText.includes(${JSON.stringify(title)}))?.getAttribute('href')`);
const BLK = 'blocked by F-06: walk manuscript cannot be created (Subject area select has no options, no expertise tags seeded)';
try {
    await page.login('eic@example.test'); await page.goto(B + '/eic');
    const deskUrl = await idOf('Sample manuscript: under_desk_review'); const reviewUrl = await idOf('Sample manuscript: under_review'); const awaitingUrl = await idOf('Sample manuscript: awaiting_reviewers');
    console.log(deskUrl, reviewUrl, awaitingUrl);
    await row(page, 'S-08', { role: 'eic', url: deskUrl + ' (substitute: seeded under_desk_review, walk manuscript missing)', mockup: 'image10', expected: 'EIC desk matches mockup 3.1 (details, files, comment box, reviewers, desk decision), a11y, fonts' }, async (ctx) => { await page.goto(B + deskUrl); await sAudit(page, ctx); });
    await row(page, 'S-11', { role: 'eic', url: reviewUrl + ' (substitute: seeded under_review, walk manuscript missing)', mockup: 'image13', expected: 'EIC decision panel matches mockup 3.4, a11y, fonts' }, async (ctx) => { await page.goto(B + reviewUrl); await sAudit(page, ctx);
        if (!(await page.ev(`!![...document.querySelectorAll('h2,h3')].find(h=>/^Decision/.test(h.innerText))`))) ctx.fail('no Decision panel on under_review desk page'); });
    // setup for S-10 (not a walk row): assign reviewer on seeded awaiting_reviewers manuscript
    await page.goto(B + awaitingUrl); await page.clickText('button', 'Assign'); await sleep(900);
    for (const [id, url, exp] of [['F-08', deskUrl, 'EIC desk decision send_to_review on walk manuscript: status awaiting_reviewers'], ['F-09', deskUrl, 'EIC assigns reviewer@example.test: assignment row with due date; reviewer bell count rises'], ['F-10', deskUrl, 'EIC posts four comments VIS-everyone/reviewers/confidential/staff; select lists the four in order'], ['F-13', deskUrl, 'EIC decides major_revisions: status major_revisions; author bell rises']])
        await row(page, id, { role: 'eic', url, expected: exp }, async (ctx) => { await page.goto(B + url); ctx.fail(BLK + '; page captured is the seeded sample desk', 'Developer'); });
    await page.login('reviewer@example.test');
    await row(page, 'S-09', { role: 'reviewer', url: '/reviewer', mockup: 'image11', expected: 'Reviewer dashboard matches mockup 3.2 with an assignment row, a11y, fonts' }, async (ctx) => { await page.goto(B + '/reviewer'); await sAudit(page, ctx); });
    const rv = await page.ev(`document.querySelector('tbody a[href*="/reviewer/assignments/"]')?.getAttribute('href')`);
    await row(page, 'S-10', { role: 'reviewer', url: rv + ' (substitute: assignment on seeded awaiting_reviewers manuscript)', mockup: 'image12', expected: 'Review form matches mockup 3.3 (rubric, comments, recommendation, summary), a11y, fonts' }, async (ctx) => { if (!rv) { ctx.fail('no assignment link on /reviewer'); return; } await page.goto(B + rv); await sAudit(page, ctx); });
    for (const [id, exp] of [['F-11', 'reviewer submits scores, comments, CONFIDENTIAL-MARKER, recommendation; accepts confirm: completed and form locked'], ['F-12', 'reviewer view shows VIS-everyone and VIS-reviewers, not VIS-confidential/VIS-staff, no author identity']])
        await row(page, id, { role: 'reviewer', url: rv ?? '/reviewer', expected: exp }, async (ctx) => { await page.goto(B + (rv ?? '/reviewer')); ctx.fail(BLK + '; page captured is a seeded sample assignment' + (id === 'F-12' ? '. Independent of that: ReviewerController passes no comments prop and Review.vue renders none, so VIS-everyone/VIS-reviewers could never appear' : ''), 'Developer'); });
    await page.login('author@example.test'); await page.goto(B + '/author');
    const mr = await idOf('Sample manuscript: major_revisions');
    await row(page, 'S-07', { role: 'author', url: mr + ' (substitute: seeded major_revisions, walk manuscript missing)', mockup: 'image9', expected: 'Author decision + revision page matches mockup 2.3 (tracker, decision, revision upload, history), a11y, fonts' }, async (ctx) => { await page.goto(B + mr); await sAudit(page, ctx); });
    for (const [id, exp] of [['F-14', 'author view and /notifications: VIS-everyone present; VIS-reviewers, VIS-confidential, VIS-staff, CONFIDENTIAL-MARKER absent'], ['F-15', 'author uploads revision and response matrix: status revision_submitted']])
        await row(page, id, { role: 'author', url: mr, expected: exp }, async (ctx) => { await page.goto(B + mr); ctx.fail(BLK + '; page captured is a seeded sample manuscript', 'Developer'); });
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
