import fs from 'node:fs';
import {launch,cleanup,row,sleep,RUN,PH} from './lib.mjs';
import {B,sAudit,fixture} from './common.mjs';
if (RUN !== 'r3') throw new Error('Continuation requires r3');
const prior=JSON.parse(fs.readFileSync(new URL('./results/F-11.json',import.meta.url)));
if (prior.run !== RUN || !prior.expected.includes('confirm accepted (window.confirm stub)') || !prior.expected.includes('CONFIDENTIAL-MARKER')) throw new Error('Missing original F-11 evidence');
const page=await launch();
const loginSafe=async (email)=>{await page.clearCookies();await page.login(email)};
const badge=()=>page.ev(`document.querySelector('header span.inline-flex')?.innerText ?? ''`);
const waitBadge=async (re,ms=10000)=>{const t=Date.now();while(Date.now()-t<ms){if(re.test(await badge()))return true;await sleep(250)}return false};
const unread=()=>page.ev(`Number(document.querySelector('aside nav a[href="/notifications"] span')?.innerText ?? 0)`);
const clickRadio=(sel)=>page.ev(`document.querySelector(${JSON.stringify(sel)}).click()`);
const ms=JSON.parse(fs.readFileSync(new URL('./state.json',import.meta.url))).msId;
const deskUrl='/eic/manuscripts/'+ms, assignUrl=prior.url, BL='blocked by F-07';
let reviewConfirmed=false,markerConfirmed=false;
const snapshot=()=>page.ev(`(()=>{const el=document.querySelector('script[data-page="app"]');if(!el)throw new Error('Missing Inertia page data');return {text:document.body.innerText,data:JSON.stringify(JSON.parse(el.textContent))}})()`);
try {
 await loginSafe('reviewer@example.test');
 const f11=await row(page,'F-11',{role:'reviewer',url:assignUrl,expected:'confirm accepted in original run; completed review and locked form persist after reload'},async(ctx)=>{
  await page.goto(B+assignUrl);
  const proof=await page.ev(`(()=>{const p=JSON.parse(document.querySelector('script[data-page="app"]').textContent).props;return {status:p.assignment.status,secret:p.assignment.review?.comments_confidential,feedback:p.assignment.review?.comments_to_authors,locked:[...document.querySelectorAll('form input,form textarea')].every(e=>e.matches(':disabled')),submit:[...document.querySelectorAll('button')].some(e=>/Submit review/.test(e.innerText))}})()`);
  ctx.note('original confirmation accepted; persisted status and form rechecked after fixing inherited-disabled harness check');
  if(proof.status!=='completed'||!proof.locked||proof.submit||!proof.secret?.includes('CONFIDENTIAL-MARKER')||!proof.feedback?.includes('VIS-reviewer-to-authors'))ctx.fail('persisted review or lock incorrect: '+JSON.stringify(proof),'Developer'); else reviewConfirmed=true;
 });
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
        await page.goto(B + '/author/manuscripts/' + ms); const author=await snapshot(); if (!author.text.includes('VIS-everyone')) ctx.fail('VIS-everyone missing on the author page', 'Developer');
        await page.goto(B + '/notifications'); const notifications=await snapshot();
        for (const [name,view] of [['author',author],['notifications',notifications]]) for (const m of ['VIS-reviewers','VIS-confidential','VIS-staff','CONFIDENTIAL-MARKER']) if (view.text.includes(m) || view.data.includes(m)) ctx.fail(m + ' leaked to '+name+' (visible text or Inertia data)', 'Developer');
        if (notifications.text.includes('VIS-everyone') || notifications.data.includes('VIS-everyone')) ctx.fail('comment text leaked into notifications', 'Developer'); });
    await row(page, 'F-15', { role: 'author', url: ms ? '/author/manuscripts/' + ms : '/author', expected: 'author uploads revision and response matrix: status revision_submitted' }, async (ctx) => {
        if (!ms) { ctx.fail(BL, 'Developer'); return; } if (!reviewConfirmed || f11.result !== 'passed' || !markerConfirmed) { ctx.fail('blocked by F-11: review not verified', 'Developer'); return; } await page.goto(B + '/author/manuscripts/' + ms); if (!(await page.ev(`!!document.querySelector('#revision')`))) { ctx.fail('no revision upload form on the author page (canRevise false)', 'Developer'); return; }
        await page.upload('#revision', [fixture('revision.docx')]); await page.upload('#response_matrix', [fixture('response-matrix.docx')]); await page.clickText('button', 'Submit revision'); if (!(await waitBadge(/Revision submitted/i, 12000))) ctx.fail('status is "' + (await badge()) + '" after the revision upload'); });
} finally { cleanup(); }

