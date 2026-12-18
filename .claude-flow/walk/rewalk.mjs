// Re-walk (plan 02-09 Task 2): S-04..S-11 and F-01..F-15 on a freshly seeded database. DO NOT run before the Developer's reseed and run id r2.
// Headless Chrome over CDP, temp profile, local app only. No source or DB changes except app actions through the UI.
import fs from 'node:fs';
import { launch, cleanup, row, sleep, TITLE, RUN, PH, A11Y, setState, state } from './lib.mjs';
import { B, sAudit, fixture, fillDetails, step, focusOnPanel, noArea } from './common.mjs';

if (RUN === 'r1') { console.log('run-id.txt still says r1: the Developer has not reseeded. Refusing to run.'); process.exit(2); }
const page = await launch();
const logins = [];
const loginSafe = async (email) => { const now = Date.now(); while (logins.filter((t) => now - t < 62000 && Date.now() - t < 62000).length >= 4) await sleep(3000); logins.push(Date.now()); await page.clearCookies(); await page.login(email); };
const badge = () => page.ev(`document.querySelector('header span.inline-flex')?.innerText ?? ''`);
const waitBadge = async (re, ms = 10000) => { const t = Date.now(); while (Date.now() - t < ms) { if (re.test(await badge())) return true; await sleep(250); } return false; };
const unread = () => page.ev(`Number(document.querySelector('aside nav a[href="/notifications"] span.rounded-full')?.innerText ?? 0)`);
const clickRadio = (sel) => page.ev(`document.querySelector(${JSON.stringify(sel)}).click()`);
const checkAttest = () => page.ev(`document.querySelectorAll('input[type=checkbox]').forEach(c=>{ if(!c.checked) c.click() })`);
let ms = null, deskUrl = null, assignUrl = null, reviewConfirmed = false, markerConfirmed = false;
const snapshot = () => page.ev(`(()=>{const el=document.querySelector('script[data-page="app"]');if(!el)throw new Error('Missing Inertia page data');return {text:document.body.innerText,data:JSON.stringify(JSON.parse(el.textContent))}})()`);
try {
    // ---------------- guest ----------------
    await page.clearCookies();
    await row(page, 'S-04', { role: 'guest', url: '/login', mockup: 'image6', expected: 'Login screen matches mockup 1.4, labelled fields, one h1, header/nav/main landmarks, focus rings, fonts' }, async (ctx) => { await page.goto(B + '/login'); await sAudit(page, ctx); });
    await row(page, 'F-01', { role: 'guest', url: '/login', expected: 'wrong author password shows inline error and stays on /login; six wrong passwords for language_editor show the throttle message' }, async (ctx) => {
        await page.goto(B + '/login'); await page.type('#email', 'author@example.test'); await page.type('#password', 'wrong-password'); await page.click('form button.btn-primary'); await sleep(900);
        if ((await page.path()) !== '/login') ctx.fail('left /login after wrong password'); const e1 = await page.ev(`document.querySelector('[role=alert]')?.innerText ?? ''`); if (!e1) ctx.fail('no inline error after wrong password'); else ctx.note('inline error: ' + e1);
        let last = ''; for (let i = 0; i < 7; i++) { await page.goto(B + '/login'); await page.type('#email', 'language_editor@example.test'); await page.type('#password', 'bad' + i); await page.click('form button.btn-primary'); await sleep(800); last = await page.ev(`document.querySelector('[role=alert]')?.innerText ?? ''`); if (/too many|throttl|try again in|seconds/i.test(last)) { ctx.note(`throttle message after attempt ${i + 1}: ${last}`); break; } }
        if (!/too many|throttl|try again in|seconds/i.test(last)) ctx.fail('no throttle message after repeated wrong passwords; last alert: ' + last, 'Developer');
    });
    logins.push(Date.now(), Date.now(), Date.now(), Date.now()); // the six wrong attempts filled the throttle bucket: wait it out
    // ---------------- author ----------------
    await row(page, 'F-02', { role: 'author', url: '/login', expected: 'author@example.test logs in and lands on /author' }, async (ctx) => { await loginSafe('author@example.test'); if ((await page.path()) !== '/author') ctx.fail('landed on ' + (await page.path()), 'Developer'); });
    await row(page, 'S-05', { role: 'author', url: '/author', mockup: 'image7', expected: 'Author dashboard matches mockup 2.1 (stat cards, tracker, action strip, My submissions with ID/reference), a11y, fonts' }, async (ctx) => { await page.goto(B + '/author'); await sAudit(page, ctx); });
    await row(page, 'F-03', { role: 'author', url: '/author/manuscripts/create', expected: 'Continue on empty step 1 keeps wizard-step-1, wizard-step-2 absent, validation bubble on Title' }, async (ctx) => {
        await page.goto(B + '/author/manuscripts/create'); await page.clickText('button', 'Continue to files');
        if ((await step(page)) !== '1') ctx.fail('not on step 1'); if (await page.ev(`!!document.querySelector('[data-testid="wizard-step-2"]')`)) ctx.fail('wizard-step-2 present');
        if (!(await page.ev(`document.activeElement?.id==='title' && document.querySelector('#title').validity.valueMissing`))) ctx.fail('Title not focused/flagged invalid'); });
    await row(page, 'S-06', { role: 'author', url: '/author/manuscripts/create', mockup: 'image8', expected: 'Submit wizard matches mockup 2.2 on all three panels; focus moves to the step panel on each change; a11y on each panel' }, async (ctx) => {
        await page.goto(B + '/author/manuscripts/create'); await sAudit(page, ctx); await page.shot(`${PH}/screens/S-06-step1.png`);
        if (await noArea(page)) { ctx.fail('Subject area select has no options', 'Developer'); return; }
        await fillDetails(page); await page.clickText('button', 'Continue to files'); await sleep(400);
        if ((await step(page)) !== '2') { ctx.fail('did not reach step 2'); return; }
        if ((await focusOnPanel(page)) !== 'wizard-step-2') ctx.fail('focus not on step 2 panel'); (await page.ev(A11Y)).forEach((m) => ctx.fail('step2 a11y: ' + m)); await page.shot(`${PH}/screens/S-06-step2.png`);
        await page.upload('#file_anonymized', [fixture('anonymized.docx')]); await page.upload('#file_identified', [fixture('identified.docx')]); await checkAttest();
        await page.clickText('button', 'Continue to review'); await sleep(400);
        if ((await step(page)) !== '3') { ctx.fail('did not reach step 3'); return; } if ((await focusOnPanel(page)) !== 'wizard-step-3') ctx.fail('focus not on step 3 panel'); (await page.ev(A11Y)).forEach((m) => ctx.fail('step3 a11y: ' + m));
        ctx.note('extra shots S-06-step1.png, S-06-step2.png; S-06.png is step 3'); });
    await row(page, 'F-04', { role: 'author', url: '/author/manuscripts/create', expected: 'Save draft on step 1 with title and Article type: flash Draft saved, URL has ?draft=id, /author shows draft row with Resume' }, async (ctx) => {
        await page.goto(B + '/author/manuscripts/create'); await page.type('#title', TITLE); await page.select('#atype', 'original_research'); await page.clickText('button', 'Save draft'); await page.waitFor(`location.search.includes('draft=')`, 8000); await sleep(500);
        const m = (await page.path()).match(/draft=(\d+)/); if (!m) ctx.fail('URL has no ?draft=id', 'Developer'); else setState({ draftId: m[1] }); if (!/Draft saved/i.test(await page.text())) ctx.fail('no "Draft saved" flash');
        await page.goto(B + '/author'); const info = await page.ev(`(()=>{const tr=[...document.querySelectorAll('tbody tr')].filter(r=>r.innerText.includes(${JSON.stringify(TITLE)}));return {n:tr.length,t:tr[0]?.innerText}})()`);
        if (info.n !== 1) ctx.fail('draft rows with walk title: ' + info.n); else if (!/Draft/i.test(info.t) || !/Resume/.test(info.t)) ctx.fail('row lacks Draft/Resume'); });
    await row(page, 'F-05', { role: 'author', url: '/author', expected: 'Resume from /author opens wizard with title and article type filled in' }, async (ctx) => {
        await page.goto(B + '/author'); const href = await page.ev(`[...document.querySelectorAll('tbody tr')].find(r=>r.innerText.includes(${JSON.stringify(TITLE)}))?.querySelector('a')?.getAttribute('href')`); if (!href) { ctx.fail('no Resume link'); return; }
        await page.click(`tbody a[href="${href}"]`); await page.waitFor(`location.pathname.includes('/create')`, 6000); await sleep(500);
        const v = await page.ev(`({t:document.querySelector('#title')?.value,a:document.querySelector('#atype')?.value})`); if (v.t !== TITLE) ctx.fail('title not prefilled: ' + v.t); if (v.a !== 'original_research') ctx.fail('article type not prefilled: ' + v.a); setState({ resumeUrl: await page.path() }); });
    await row(page, 'F-06', { role: 'author', url: '/author/manuscripts/create?draft=', expected: 'invalid file 1 (not-a-docx.docx) + valid file 2: submit on step 3 returns to wizard-step-2 with the file_anonymized error' }, async (ctx) => {
        await page.goto(B + state().resumeUrl); if (await noArea(page)) { ctx.fail('Subject area select has no options', 'Developer'); return; } await fillDetails(page);
        await page.clickText('button', 'Continue to files'); await sleep(400); await page.upload('#file_anonymized', [fixture('not-a-docx.docx')]); await page.upload('#file_identified', [fixture('identified.docx')]); await checkAttest();
        await page.clickText('button', 'Continue to review'); await sleep(400); await page.clickText('button', 'Submit manuscript'); await page.waitFor(`document.querySelector('[data-testid="wizard-step-2"]')`, 10000); await sleep(700);
        if ((await step(page)) !== '2') ctx.fail('returned to step ' + (await step(page)) + ' instead of 2'); const err = await page.ev(`[...document.querySelectorAll('[role=alert]')].map(e=>e.innerText).join(' / ')`); if (!err) ctx.fail('no file_anonymized error shown'); else ctx.note('error: ' + err); });
    await row(page, 'F-07', { role: 'author', url: '/author/manuscripts/create?draft=', expected: 'submit the resumed draft with valid files: /author lists the walk title once with status submitted' }, async (ctx) => {
        if ((await step(page)) !== '2') { ctx.fail('blocked by F-06', 'Developer'); return; }
        await page.upload('#file_anonymized', [fixture('anonymized.docx')]); await page.upload('#file_identified', [fixture('identified.docx')]); await page.clickText('button', 'Continue to review'); await sleep(400);
        await page.clickText('button', 'Submit manuscript'); await page.waitFor(`/^\\/author\\/manuscripts\\/\\d+$/.test(location.pathname)`, 12000); await sleep(500);
        const m = (await page.path()).match(/\/author\/manuscripts\/(\d+)/); if (m) { ms = m[1]; setState({ msId: ms }); } else ctx.fail('no redirect to manuscript page: ' + (await page.path()));
        await page.goto(B + '/author'); const rows = await page.ev(`[...document.querySelectorAll('tbody tr')].filter(r=>r.innerText.includes(${JSON.stringify(TITLE)})).map(r=>r.innerText.replace(/\\s+/g,' '))`);
        if (rows.length !== 1) ctx.fail('walk title rows: ' + rows.length); else if (!/Submitted/i.test(rows[0])) ctx.fail('status not submitted: ' + rows[0]); });
    // ---------------- eic ----------------
    await loginSafe('eic@example.test'); await page.goto(B + '/eic'); deskUrl = await page.ev(`[...document.querySelectorAll('a[href*="/eic/manuscripts/"]')].find(a=>a.closest('tr')?.innerText.includes(${JSON.stringify(TITLE)}))?.getAttribute('href')`);
    const BL = 'blocked by F-07: walk manuscript missing';
    await row(page, 'F-08', { role: 'eic', url: deskUrl ?? '/eic', expected: 'EIC desk decision send_to_review on the walk manuscript: status awaiting_reviewers' }, async (ctx) => {
        if (!deskUrl) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + deskUrl); await page.clickText('button', 'Send to peer review'); if (!(await waitBadge(/Awaiting reviewers/i))) ctx.fail('status is "' + (await badge()) + '" 10 s after the decision'); });
    await row(page, 'F-09', { role: 'eic', url: deskUrl ?? '/eic', expected: 'EIC assigns reviewer@example.test: assignment row with due date shown on the desk; reviewer bell count rises (checked at reviewer login)' }, async (ctx) => {
        if (!deskUrl) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + deskUrl);
        const sel = await page.ev(`(()=>{const li=[...document.querySelectorAll('li')].find(l=>/Reviewer Demo/.test(l.innerText)&&l.querySelector('button'));if(!li)return null;li.querySelector('button').setAttribute('data-wk','1');return '[data-wk="1"]'})()`);
        if (!sel) { ctx.fail('no Assign button for Reviewer Demo'); return; } await page.click(sel); await sleep(1500);
        const li = await page.ev(`[...document.querySelectorAll('ul[aria-label="Assigned reviewers"] li')].map(l=>l.innerText.replace(/\\s+/g,' '))`); ctx.note('assigned list: ' + JSON.stringify(li));
        if (!li.some((t) => /Reviewer Demo/.test(t) && /Due/.test(t))) ctx.fail('no assigned-reviewer row with a due date on the desk', 'Developer'); });
    await row(page, 'F-10', { role: 'eic', url: deskUrl ?? '/eic', expected: 'EIC posts four comments (VIS-everyone/reviewers/confidential/staff); select lists the four options in order; thread shows four badges' }, async (ctx) => {
        if (!deskUrl) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + deskUrl);
        const opts = await page.ev(`[...document.querySelectorAll('#comment-vis[role=radiogroup] input[name=visibility]')].map(o=>({value:o.value,label:o.getAttribute('aria-label')}))`); if (JSON.stringify(opts) !== JSON.stringify(['everyone', 'reviewers', 'confidential', 'staff'].map(v=>({value:v,label:v})))) ctx.fail('visibility options: ' + JSON.stringify(opts));
        for (const v of ['everyone', 'reviewers', 'confidential', 'staff']) { await page.type('#comment-body', 'VIS-' + v); await page.click(`input[name="visibility"][value="${v}"]`); await page.clickText('button', 'Post comment'); await page.waitFor(`document.body.innerText.includes('VIS-${v}')`, 8000); await sleep(300); }
        const badges = await page.ev(`[...document.querySelectorAll('section[aria-label=Comments] li')].map(li=>li.innerText)`); ctx.note('comment rows: ' + JSON.stringify(badges));
        for (const [marker,label] of [['everyone','Everyone'],['reviewers','Reviewers'],['confidential','Confidential'],['staff','Internal staff']]) if (!badges.some(t=>t.includes('VIS-'+marker) && t.includes(label))) ctx.fail('missing correct visibility badge for VIS-'+marker); });
    await row(page, 'S-08', { role: 'eic', url: deskUrl ?? '/eic', mockup: 'image10', expected: 'EIC desk matches mockup 3.1 (chips, ID/Received/Keywords, files, assigned reviewers, comments, desk decision area), a11y, fonts' }, async (ctx) => { if (!deskUrl) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + deskUrl); await sAudit(page, ctx); });
    // ---------------- reviewer ----------------
    await loginSafe('reviewer@example.test');
    await row(page, 'S-09', { role: 'reviewer', url: '/reviewer', mockup: 'image11', expected: 'Reviewer dashboard matches mockup 3.2 with the walk assignment, a11y, fonts' }, async (ctx) => { await page.goto(B + '/reviewer'); await sAudit(page, ctx); assignUrl = await page.ev(`[...document.querySelectorAll('tbody tr')].find(r=>r.innerText.includes(${JSON.stringify(TITLE)}))?.querySelector('a')?.getAttribute('href')`); if (!assignUrl) ctx.fail('walk assignment not listed', 'Developer'); const u = await unread(); ctx.note('reviewer notification badge: ' + u + ' (fresh seed baseline 0)'); if (u < 1) ctx.fail('reviewer bell count did not rise after assignment (F-09)', 'Developer'); });
    await row(page, 'S-10', { role: 'reviewer', url: assignUrl ?? '/reviewer', mockup: 'image12', expected: 'Review form matches mockup 3.3 (rubric, recommendation, summary), a11y, fonts' }, async (ctx) => { if (!assignUrl) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + assignUrl); await sAudit(page, ctx); });
    const f11 = await row(page, 'F-11', { role: 'reviewer', url: assignUrl ?? '/reviewer', expected: 'reviewer submits scores 1-5, comments, CONFIDENTIAL-MARKER, recommendation; accepts the confirm: assignment completed and form locked' }, async (ctx) => {
        if (!assignUrl) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + assignUrl);
        for (const [k, v] of [['originality', 4], ['methodology', 3], ['clarity', 5], ['literature', 4]]) await clickRadio(`input[name=${k}][value="${v}"]`);
        await page.type('#cta', 'Relevant and well written. VIS-reviewer-to-authors.'); await page.type('#ccf', 'CONFIDENTIAL-MARKER sound study.'); await clickRadio('input[name=recommendation][value=major_revisions]');
        await page.ev(`window.__confirmMsgs=[];window.confirm=(m)=>{window.__confirmMsgs.push(m);return true}`); await page.clickText('button', 'Submit review'); await sleep(2500); const cm = await page.ev(`window.__confirmMsgs`); ctx.note('confirm accepted (window.confirm stub): ' + JSON.stringify(cm)); if (cm.length !== 1) ctx.fail('confirm invoked ' + cm.length + ' times, expected 1');
        await page.goto(B + assignUrl);
        const proof = await page.ev(`(()=>{const p=JSON.parse(document.querySelector('script[data-page="app"]').textContent).props;return {status:p.assignment.status,secret:p.assignment.review?.comments_confidential,feedback:p.assignment.review?.comments_to_authors,locked:[...document.querySelectorAll('form input,form textarea')].every(e=>e.matches(':disabled')),submit:[...document.querySelectorAll('button')].some(e=>/Submit review/.test(e.innerText))}})()`);
        if (proof.status !== 'completed' || !proof.locked || proof.submit || !proof.secret?.includes('CONFIDENTIAL-MARKER') || !proof.feedback?.includes('VIS-reviewer-to-authors')) ctx.fail('review not persisted and locked with both markers: ' + JSON.stringify(proof), 'Developer');
        else reviewConfirmed = true; });
    await row(page, 'F-12', { role: 'reviewer', url: assignUrl ?? '/reviewer', expected: 'reviewer view shows VIS-everyone and VIS-reviewers; not VIS-confidential or VIS-staff; no author name or affiliation anywhere (text and page data)' }, async (ctx) => {
        if (!assignUrl) { ctx.fail(BL, 'Developer'); return; } if (!reviewConfirmed || f11.result !== 'passed') { ctx.fail('blocked by F-11: persisted review not verified', f11.owner === '-' ? 'Developer' : f11.owner); return; } await page.goto(B + assignUrl); const {text:t,data} = await snapshot(); const html = t + '\n' + data;
        for (const m of ['VIS-everyone', 'VIS-reviewers']) if (!t.includes(m)) ctx.fail(m + ' missing from the reviewer view', 'Developer');
        for (const m of ['VIS-confidential', 'VIS-staff']) if (html.includes(m)) ctx.fail(m + ' leaked to the reviewer (page text or inertia data)', 'Developer');
        for (const m of ['Author Demo', 'author@example.test']) if (html.includes(m)) ctx.fail('author identity "' + m + '" present in the reviewer page', 'Developer');
        const keys = await page.ev(`(()=>{const p=JSON.parse(document.querySelector('script[data-page="app"]').textContent);const out=[];const walk=(v)=>{if(!v||typeof v!=='object')return;for(const [k,x] of Object.entries(v)){if(/^(authors?|author_id|author_name|author_email|affiliation|coauthors)$/i.test(k))out.push(k);walk(x)}};walk(p.props);return out})()`);
        if (keys.length) ctx.fail('author-related fields present in Inertia props: '+keys.join(', '), 'Developer'); });
    // ---------------- eic decision ----------------
    await loginSafe('eic@example.test');
    await row(page, 'S-11', { role: 'eic', url: deskUrl ?? '/eic', mockup: 'image13', expected: 'EIC decision panel matches mockup 3.4 (reviews table, decision options, revision deadline, Release decision), a11y, fonts' }, async (ctx) => { if (!deskUrl) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + deskUrl); await sAudit(page, ctx);
        if (!reviewConfirmed || f11.result !== 'passed') { ctx.fail('blocked by F-11: review not verified', 'Developer'); return; }
        const snap=await snapshot(); markerConfirmed=snap.data.includes('CONFIDENTIAL-MARKER') && snap.data.includes('VIS-reviewer-to-authors');
        if (!markerConfirmed) ctx.fail('persisted review markers absent from EIC page data', 'Developer');
        if (!(await page.ev(`!!document.querySelector('table')`))) ctx.fail('no reviews score table after the review was submitted'); });
    await row(page, 'F-13', { role: 'eic', url: deskUrl ?? '/eic', expected: 'EIC decides major_revisions with comments: status major_revisions; author bell count rises (checked at author login)' }, async (ctx) => {
        if (!deskUrl) { ctx.fail(BL, 'Developer'); return; } if (!reviewConfirmed || f11.result !== 'passed' || !markerConfirmed) { ctx.fail('blocked by F-11: review markers not verified', 'Developer'); return; } await page.goto(B + deskUrl); await clickRadio('input[name=decision][value=major_revisions]'); await page.type('#dcm', 'Please address the reviewers comments.');
        const dl = await page.ev(`!!document.querySelector('input[type=date], #revision_deadline')`); if (dl) await page.ev(`const d=document.querySelector('input[type=date], #revision_deadline'); d.value='2027-02-01'; d.dispatchEvent(new Event('input',{bubbles:true}))`);
        await page.clickText('button', 'Release decision'); if (!(await waitBadge(/Major revisions/i))) ctx.fail('status is "' + (await badge()) + '" 10 s after the decision'); });
    // ---------------- author ----------------
    await loginSafe('author@example.test');
    await row(page, 'S-07', { role: 'author', url: ms ? '/author/manuscripts/' + ms : '/author', mockup: 'image9', expected: 'Author decision + revision page matches mockup 2.3 (banner with deadline, tracker, reviewer comments, upload card, history), a11y, fonts' }, async (ctx) => { if (!ms) { ctx.fail(BL, 'Developer'); return; } await page.goto(B + '/author/manuscripts/' + ms); await sAudit(page, ctx); const u = await unread(); ctx.note('author notification badge: ' + u); if (u < 1) ctx.fail('author bell count did not rise after the decision (F-13)', 'Developer'); });
    await row(page, 'F-14', { role: 'author', url: ms ? '/author/manuscripts/' + ms + ' and /notifications' : '/author', expected: 'author view and /notifications: VIS-everyone present; VIS-reviewers, VIS-confidential, VIS-staff and CONFIDENTIAL-MARKER absent from page text and page data' }, async (ctx) => {
        if (!ms) { ctx.fail(BL, 'Developer'); return; } if (!reviewConfirmed || f11.result !== 'passed' || !markerConfirmed) { ctx.fail('blocked by F-11: confidential marker not verified in persisted review', 'Developer'); return; }
        await page.goto(B + '/author/manuscripts/' + ms); await page.click('#fb-tab-editor'); const author=await snapshot(); if (!author.text.includes('VIS-everyone')) ctx.fail('VIS-everyone missing on the author page', 'Developer');
        await page.goto(B + '/notifications'); const notifications=await snapshot();
        for (const [name,view] of [['author',author],['notifications',notifications]]) for (const m of ['VIS-reviewers','VIS-confidential','VIS-staff','CONFIDENTIAL-MARKER']) if (view.text.includes(m) || view.data.includes(m)) ctx.fail(m + ' leaked to '+name+' (visible text or Inertia data)', 'Developer');
        if (notifications.text.includes('VIS-everyone') || notifications.data.includes('VIS-everyone')) ctx.fail('comment text leaked into notifications', 'Developer'); });
    await row(page, 'F-15', { role: 'author', url: ms ? '/author/manuscripts/' + ms : '/author', expected: 'author uploads revision and response matrix: status revision_submitted' }, async (ctx) => {
        if (!ms) { ctx.fail(BL, 'Developer'); return; } if (!reviewConfirmed || f11.result !== 'passed' || !markerConfirmed) { ctx.fail('blocked by F-11: review not verified', 'Developer'); return; } await page.goto(B + '/author/manuscripts/' + ms); if (!(await page.ev(`!!document.querySelector('#revision')`))) { ctx.fail('no revision upload form on the author page (canRevise false)', 'Developer'); return; }
        await page.upload('#revision', [fixture('revision.docx')]); await page.upload('#response_matrix', [fixture('response-matrix.docx')]); await page.clickText('button', 'Submit revision'); if (!(await waitBadge(/Revision submitted/i, 12000))) ctx.fail('status is "' + (await badge()) + '" after the revision upload'); });
} finally { cleanup(); }
