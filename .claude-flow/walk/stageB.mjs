import { launch, cleanup, row, sleep, TITLE, setState } from './lib.mjs';
import { B, sAudit, fixture, fillDetails, step, focusOnPanel } from './common.mjs';
const page = await launch();
try {
    await row(page, 'F-02', { role: 'author', url: '/login', expected: 'author@example.test logs in and lands on /author' }, async (ctx) => {
        await page.clearCookies(); await page.login('author@example.test'); const p = await page.path(); if (p !== '/author') ctx.fail('landed on ' + p, 'Developer');
    });
    await row(page, 'S-05', { role: 'author', url: '/author', mockup: 'image7', expected: 'Author dashboard matches mockup 2.1: stat cards, active submission tracker, My submissions table, a11y, fonts' }, async (ctx) => {
        await page.goto(B + '/author'); await sAudit(page, ctx);
    });
    await row(page, 'F-03', { role: 'author', url: '/author/manuscripts/create', expected: 'Continue on empty step 1 keeps wizard-step-1, wizard-step-2 absent, validation bubble on Title' }, async (ctx) => {
        await page.goto(B + '/author/manuscripts/create'); await page.clickText('button', 'Continue to files');
        if ((await step(page)) !== '1') ctx.fail('not on step 1 after empty Continue: step ' + (await step(page)));
        if (await page.ev(`!!document.querySelector('[data-testid="wizard-step-2"]')`)) ctx.fail('wizard-step-2 present');
        if (!(await page.ev(`document.activeElement?.id==='title' && document.querySelector('#title').validity.valueMissing`))) ctx.fail('Title not focused/flagged invalid');
    });
    await row(page, 'S-06', { role: 'author', url: '/author/manuscripts/create', mockup: 'image8', expected: 'Submit wizard matches mockup 2.2 on all three panels; step change moves focus to the step panel; a11y' }, async (ctx) => {
        await page.goto(B + '/author/manuscripts/create'); await sAudit(page, ctx);
        await page.shot(`${(await import('./lib.mjs')).PH}/screens/S-06-step1.png`);
        await fillDetails(page); await page.clickText('button', 'Continue to files'); await sleep(400);
        if ((await step(page)) !== '2') ctx.fail('did not reach step 2 with valid step 1'); 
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
    await row(page, 'F-04', { role: 'author', url: '/author/manuscripts/create', expected: 'Save draft on step 1 with title and Article type: flash Draft saved, URL has ?draft=id, /author shows draft row with Resume link' }, async (ctx) => {
        await page.goto(B + '/author/manuscripts/create'); await page.type('#title', TITLE); await page.select('#atype', 'original_research');
        await page.clickText('button', 'Save draft'); await page.waitFor(`location.search.includes('draft=')`, 8000); await sleep(500);
        const p = await page.path(); const m = p.match(/draft=(\d+)/); if (!m) ctx.fail('URL has no ?draft=id: ' + p, 'Developer'); else setState({ draftId: m[1] });
        if (!/Draft saved/i.test(await page.text())) ctx.fail('no "Draft saved" flash');
        await page.goto(B + '/author'); const info = await page.ev(`(()=>{const tr=[...document.querySelectorAll('tbody tr')].filter(r=>r.innerText.includes(${JSON.stringify(TITLE)}));return {n:tr.length,t:tr[0]?.innerText,href:tr[0]?.querySelector('a')?.getAttribute('href')}})()`);
        if (info.n !== 1) ctx.fail('draft rows with walk title: ' + info.n); else if (!/Draft/i.test(info.t) || !/Resume/.test(info.t)) ctx.fail('row lacks Draft/Resume: ' + info.t.replace(/\s+/g, ' ')); ctx.note('resume href ' + info.href);
    });
    await row(page, 'F-05', { role: 'author', url: '/author', expected: 'Resume from /author opens wizard with title and article type filled in' }, async (ctx) => {
        await page.goto(B + '/author'); const href = await page.ev(`[...document.querySelectorAll('tbody tr')].find(r=>r.innerText.includes(${JSON.stringify(TITLE)}))?.querySelector('a')?.getAttribute('href')`);
        if (!href) { ctx.fail('no Resume link for walk draft'); return; }
        await page.click(`tbody a[href="${href}"]`); await page.waitFor(`location.pathname.includes('/create')`, 6000); await sleep(500);
        const v = await page.ev(`({t:document.querySelector('#title')?.value,a:document.querySelector('#atype')?.value})`);
        if (v.t !== TITLE) ctx.fail('title not prefilled: ' + v.t); if (v.a !== 'original_research') ctx.fail('article type not prefilled: ' + v.a);
        setState({ resumeUrl: await page.path() });
    });
    await row(page, 'F-06', { role: 'author', url: '/author/manuscripts/create?draft=', expected: 'invalid file 1 (not-a-docx.docx) + valid file 2: submit on step 3 returns to wizard-step-2 with file_anonymized error' }, async (ctx) => {
        await page.goto(B + (await import('./lib.mjs')).state().resumeUrl); await fillDetails(page);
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
        if ((await step(page)) !== '2') { ctx.fail('blocked by F-06: wizard not on step 2'); return; }
        await page.upload('#file_anonymized', [fixture('anonymized.docx')]); await page.upload('#file_identified', [fixture('identified.docx')]);
        await page.clickText('button', 'Continue to review'); await sleep(400);
        await page.clickText('button', 'Submit manuscript'); await page.waitFor(`location.pathname.startsWith('/author/manuscripts/') && !location.pathname.includes('create')`, 10000); await sleep(500);
        const m = (await page.path()).match(/\/author\/manuscripts\/(\d+)/); if (m) setState({ msId: m[1] }); else ctx.fail('no redirect to manuscript page: ' + (await page.path()));
        await page.goto(B + '/author'); const info = await page.ev(`[...document.querySelectorAll('tbody tr')].filter(r=>r.innerText.includes(${JSON.stringify(TITLE)})).map(r=>r.innerText.replace(/\\s+/g,' '))`);
        if (info.length !== 1) ctx.fail('walk title rows on /author: ' + info.length); else if (!/Submitted/i.test(info[0])) ctx.fail('status not submitted: ' + info[0]);
    });
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
