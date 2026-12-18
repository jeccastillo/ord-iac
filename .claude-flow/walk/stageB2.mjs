import { launch, cleanup, row, sleep, TITLE, setState } from './lib.mjs';
import { B, noArea, sAudit, fixture, fillDetails, step, focusOnPanel } from './common.mjs';
const page = await launch();
try {
    await page.login('author@example.test');
    await row(page, 'S-05', { role: 'author', url: '/author', mockup: 'image7', expected: 'Author dashboard matches mockup 2.1: stat cards, active submission tracker, My submissions table, a11y, fonts' }, async (ctx) => {
        await page.goto(B + '/author'); await sAudit(page, ctx);
    });
    await row(page, 'S-06', { role: 'author', url: '/author/manuscripts/create', mockup: 'image8', expected: 'Submit wizard matches mockup 2.2 on all three panels; step change moves focus to the step panel; a11y' }, async (ctx) => {
        await page.goto(B + '/author/manuscripts/create'); await sAudit(page, ctx);
        await page.shot(`${(await import('./lib.mjs')).PH}/screens/S-06-step1.png`);
        await fillDetails(page); await page.clickText('button', 'Continue to files'); await sleep(400);
        if ((await step(page)) !== '2') ctx.fail('did not reach step 2 with otherwise valid step 1: ' + (await noArea(page) ? 'Subject area select has no options (no expertise tags seeded), so the required field cannot be filled; panels 2 and 3 not reachable' : 'unknown'), 'Developer'); 
        else { if ((await focusOnPanel(page)) !== 'wizard-step-2') ctx.fail('focus not moved to step 2 panel after Continue');
            const a = await page.ev((await import('./lib.mjs')).A11Y); a.forEach((m) => ctx.fail('step2 a11y: ' + m));
            await page.shot(`${(await import('./lib.mjs')).PH}/screens/S-06-step2.png`);
            await page.upload('#file_anonymized', [fixture('anonymized.docx')]); await page.upload('#file_identified', [fixture('identified.docx')]);
            await page.click('input[type=checkbox]'); await page.ev(`document.querySelectorAll('input[type=checkbox]')[1].click()`);
            await page.clickText('button', 'Continue to review'); await sleep(400);
            if ((await step(page)) !== '3') ctx.fail('did not reach step 3');
            else { if ((await focusOnPanel(page)) !== 'wizard-step-3') ctx.fail('focus not moved to step 3 panel');
                const b = await page.ev((await import('./lib.mjs')).A11Y); b.forEach((m) => ctx.fail('step3 a11y: ' + m)); } }
        ctx.note('extra shots: S-06-step1.png, S-06-step2.png; S-06.png is step 3');
    });
    await row(page, 'F-06', { role: 'author', url: '/author/manuscripts/create?draft=', expected: 'invalid file 1 (not-a-docx.docx) + valid file 2: submit on step 3 returns to wizard-step-2 with file_anonymized error' }, async (ctx) => {
        await page.goto(B + (await import('./lib.mjs')).state().resumeUrl); await fillDetails(page);
        if (await noArea(page)) { ctx.fail('Subject area select has no options (no expertise tags seeded): step 1 cannot be completed, so the file-error path cannot be exercised', 'Developer'); return; }
        await page.clickText('button', 'Continue to files'); await sleep(400);
        await page.upload('#file_anonymized', [fixture('not-a-docx.docx')]); await page.upload('#file_identified', [fixture('identified.docx')]);
        await page.click('input[type=checkbox]'); await page.ev(`document.querySelectorAll('input[type=checkbox]')[1].click()`);
        await page.clickText('button', 'Continue to review'); await sleep(400);
        await page.clickText('button', 'Submit manuscript'); await page.waitFor(`document.querySelector('[data-testid="wizard-step-2"]') || document.querySelector('[data-testid="wizard-step-3"] .err')`, 8000); await sleep(700);
        const s = await step(page); if (s !== '2') ctx.fail('returned to step ' + s + ' instead of 2');
        const err = await page.ev(`[...document.querySelectorAll('[role=alert]')].map(e=>e.innerText).join(' / ')`);
        if (!/./.test(err)) ctx.fail('no file_anonymized error displayed'); else ctx.note('error shown: ' + err);
    });
    await row(page, 'F-07', { role: 'author', url: '/author/manuscripts/create?draft=', expected: 'submit resumed draft with valid files: /author lists the walk title once with status submitted' }, async (ctx) => {
        if ((await step(page)) !== '2') { ctx.fail('blocked by F-06: wizard not on step 2', 'Developer'); return; }
        await page.upload('#file_anonymized', [fixture('anonymized.docx')]); await page.upload('#file_identified', [fixture('identified.docx')]);
        await page.clickText('button', 'Continue to review'); await sleep(400);
        await page.clickText('button', 'Submit manuscript'); await page.waitFor(`location.pathname.startsWith('/author/manuscripts/') && !location.pathname.includes('create')`, 10000); await sleep(500);
        const m = (await page.path()).match(/\/author\/manuscripts\/(\d+)/); if (m) setState({ msId: m[1] }); else ctx.fail('no redirect to manuscript page: ' + (await page.path()));
        await page.goto(B + '/author'); const info = await page.ev(`[...document.querySelectorAll('tbody tr')].filter(r=>r.innerText.includes(${JSON.stringify(TITLE)})).map(r=>r.innerText.replace(/\\s+/g,' '))`);
        if (info.length !== 1) ctx.fail('walk title rows on /author: ' + info.length); else if (!/Submitted/i.test(info[0])) ctx.fail('status not submitted: ' + info[0]);
    });
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
