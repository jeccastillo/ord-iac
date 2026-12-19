// Phase 3 browser walk (run r1). Real headless Chrome over CDP against 127.0.0.1:8000 on a throwaway SQLite db.
// Usage: node walk3.mjs [row ids...]  (default: every row in dependency order)
import fs from 'node:fs';
import { launch, cleanup, row, sleep, PH, A11Y } from './lib3.mjs';
const mobile = async (page, ctx, id) => { const w = await page.shotW(`${PH}/screens/${id}-390.png`, 390); if (w > 391) ctx.fail('390px layout overflows horizontally (scrollWidth ' + w + ')', 'UI/UX'); await page.goto(await page.ev('location.href')); };

const B = 'http://127.0.0.1:8000';
const FX = (n) => `${PH}/fixtures/${n}`;
const only = process.argv.slice(2);
const results = [];
const page = await launch();
process.on('exit', cleanup);

const data = async () => JSON.parse(await page.ev(`(document.querySelector('script[data-page]')?.textContent) ?? document.getElementById('app')?.dataset.page`));
const props = async () => { const d = await data(); return page.ev(`fetch(location.href,{headers:{'X-Inertia':'true','X-Inertia-Version':${JSON.stringify(d.version)},'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()).then(j=>j.props)`); };
const everything = async () => { const { auth, ...rest } = await props(); return (await page.text()) + "\n" + JSON.stringify(rest); };
const status = (url) => page.ev(`fetch(${JSON.stringify(url)},{credentials:'same-origin',redirect:'manual'}).then(r=>r.status)`);
const setVal = (sel, v) => page.ev(`(()=>{const e=document.querySelector(${JSON.stringify(sel)});e.value=${JSON.stringify(v)};e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}))})()`);
const exists = (sel) => page.ev(`!!document.querySelector(${JSON.stringify(sel)})`);
const has = (txt, s) => txt.includes(s);
const yesterday = new Date(Date.now() - 86400000).toISOString().slice(0, 10);
const S = (id, meta, fn, opts) => run(id, meta, async (ctx) => { await fn(ctx); const a = await page.ev(A11Y); a.forEach((m) => ctx.fail('a11y: ' + m)); }, opts);
async function run(id, meta, fn, opts) { if (only.length && !only.includes(id)) return; results.push(await row(page, id, meta, fn, opts)); }
const must = (ctx, cond, msg, who = 'Developer') => { if (!cond) ctx.fail(msg, who); };
const LEAK = ['Reviewer Demo', 'reviewer@example.test'];
const guest = async (path) => { await page.clearCookies(); await page.goto(B + path); };

// ---- S-01 / S-03 / S-04 / S-05 / S-06 (state before the flow) -------------------------------------------------
await page.login('eic@example.test');
await S('S-01', { role: 'eic', url: '/eic/copyediting', mockup: '3.4 queue', expected: 'accepted/copyediting/ready rows; per-row editor select and Assign' }, async (ctx) => {
    await page.goto(B + '/eic/copyediting'); const t = await everything();
    must(ctx, await exists('[data-testid=copyediting-queue]'), 'queue container missing', 'UI/UX');
    must(ctx, has(t, 'Demo copyediting accepted') && has(t, 'Demo copyediting in progress') && has(t, 'Demo copyediting ready'), 'seeded accepted/copyediting/ready rows not all listed');
    must(ctx, await exists('#le-23') && await exists('[data-testid=assign-submit-23]'), 'assign controls missing for accepted manuscript 23', 'UI/UX');
    must(ctx, await page.ev(`document.querySelector('[data-testid=assign-submit-23]').disabled`), 'Assign enabled before an editor is chosen', 'UI/UX');
    LEAK.forEach((m) => must(ctx, !has(t, m), 'leak marker on EIC queue: ' + m));
});

await page.login('language.editor@example.test');
await S('S-03', { role: 'language_editor', url: '/copyeditor', mockup: '3.x language editor queue', expected: 'only my copyediting manuscripts; no unassigned or other editors' }, async (ctx) => {
    await page.goto(B + '/copyeditor'); const t = await everything();
    must(ctx, await exists('[data-testid=copyeditor-queue]'), 'queue container missing', 'UI/UX');
    must(ctx, has(t, 'Demo copyediting in progress'), 'own assigned manuscript missing');
    must(ctx, !has(t, 'Sample manuscript: copyediting'), 'another editor manuscript visible in queue');
    must(ctx, !has(t, 'Demo copyediting accepted'), 'unassigned accepted manuscript visible in queue');
});
await S('S-04', { role: 'language_editor', url: '/copyeditor/manuscripts/24', mockup: '3.x language editor manuscript', expected: 'files incl. earlier copyedited version, upload field, mark-done control' }, async (ctx) => {
    await page.goto(B + '/copyeditor/manuscripts/24'); const t = await everything();
    must(ctx, await exists('[data-testid=copyeditor-files]') && await exists('#copyedited_file') && await exists('[data-testid=language-done]'), 'files / upload / mark-done controls missing', 'UI/UX');
    must(ctx, has(t, 'copyedited.pdf'), 'seeded copyedited v1 not listed');
    LEAK.forEach((m) => must(ctx, !has(t, m), 'leak marker on editor manuscript: ' + m));
    must(ctx, !/"kind":"(anonymized|published_pdf|review)/.test(t), 'non-editor file kinds exposed to language editor');
});

await page.login('research_admin@example.test');
await S('S-05', { role: 'research_admin', url: '/admin/content', mockup: '3.x content hub', expected: 'tabs pages/news/activities/issues with New buttons' }, async (ctx) => {
    await page.goto(B + '/admin/content'); const t = await everything();
    must(ctx, await exists('[data-testid=content-pages]') && await exists('[data-testid=new-pages]'), 'pages tab or New page missing', 'UI/UX');
    must(ctx, has(t, 'research-activities') || has(t, 'about-us'), 'seeded CMS pages not listed');
});
await S('S-06', { role: 'research_admin', url: '/admin/news', mockup: '3.x news editor', expected: 'title/body fields, Save, no Delete on a new record' }, async (ctx) => {
    await page.goto(B + '/admin/news');
    must(ctx, await exists('[data-testid=content-form]') && await exists('#cf-title') && await exists('#cf-body') && await exists('[data-testid=content-save]'), 'news editor fields missing', 'UI/UX');
    must(ctx, !(await exists('[data-testid=content-delete]')), 'Delete offered on a new record', 'UI/UX');
});

// ---- F-01 .. F-04 ----------------------------------------------------------------------------------------------
await page.login('eic@example.test');
await run('F-01', { role: 'eic', url: '/eic/copyediting', expected: 'assign editor to accepted ms 23 -> status copyediting; editor sees it in /copyeditor' }, async (ctx) => {
    await page.goto(B + '/eic/copyediting');
    const eid = await page.ev(`[...document.querySelectorAll('#le-23 option')].find(o=>o.textContent.includes('Demo Language Editor'))?.value`);
    must(ctx, !!eid, 'language editor not offered in select');
    await page.select('#le-23', eid); await sleep(150); await page.click('[data-testid=assign-submit-23]');
    await page.waitFor(`!document.querySelector('[data-testid=assign-submit-23]') || document.body.innerText.includes('Demo Language Editor')`, 6000); await sleep(600);
    const items = (await props()).items; const m = items.find((i) => i.id === 23);
    must(ctx, m?.status === 'copyediting' && m?.language_editor_name === 'Demo Language Editor', 'ms 23 not copyediting/assigned after Assign: ' + JSON.stringify(m));
    await page.login('language.editor@example.test'); await page.goto(B + '/copyeditor');
    must(ctx, has(await page.text(), 'Demo copyediting accepted'), 'assigned editor does not see ms 23 in own queue');
});
await run('F-02', { role: 'language_editor', url: '/copyeditor/manuscripts/23', expected: 'upload docx then pdf -> v1, v2 both listed and downloadable; language editing marked done' }, async (ctx) => {
    await page.goto(B + '/copyeditor/manuscripts/23');
    await page.upload('#copyedited_file', [FX('copyedited.docx').replace(/\//g, '\\')]); await sleep(300);
    await page.clickText('button', 'Upload'); await page.waitFor(`document.body.innerText.includes('copyedited.docx')`, 8000); await sleep(500);
    await page.upload('#copyedited_file', [FX('copyedit-v2.pdf').replace(/\//g, '\\')]); await sleep(300);
    await page.clickText('button', 'Upload'); await page.waitFor(`document.body.innerText.includes('copyedit-v2.pdf')`, 8000); await sleep(500);
    const files = (await props()).files.filter((f) => f.kind === 'copyedited');
    must(ctx, files.length === 2 && files[0].version === 1 && files[1].version === 2, 'expected copyedited v1 and v2, got ' + JSON.stringify(files.map((f) => [f.name, f.version])));
    for (const f of files) { const s = await status(f.url); must(ctx, s === 200, `file v${f.version} download status ${s}`); }
    await page.click('[data-testid=language-done]'); await page.waitFor(`!!document.querySelector('[data-testid=language-done-badge]')`, 6000);
    must(ctx, await exists('[data-testid=language-done-badge]'), 'language-done badge not shown');
    must(ctx, await page.ev(`document.querySelector('[data-testid=language-done]').disabled`), 'mark-done button still enabled after marking');
});
await run('F-03', { role: 'language_editor', url: '/copyeditor/manuscripts/13 and /8', expected: 'other editor manuscript (13) and unassigned manuscript (8) both 403', allow: /status of (403|405)/ }, async (ctx) => {
    for (const id of [13, 8]) { const s = await status(`/copyeditor/manuscripts/${id}`); must(ctx, s === 403, `ms ${id} status ${s}, expected 403`); }
    for (const id of [13, 8]) { const s = await status(`/copyeditor/manuscripts/${id}/upload`); must(ctx, s === 405 || s === 403, `GET upload ${id}: ${s}`); }
    await page.goto(B + '/copyeditor/manuscripts/13'); const t = await page.text();
    must(ctx, has(t, '403') || /forbidden|not authorized|unauthorized/i.test(t), 'no visible 403 page for other editor ms');
});
await page.login('eic@example.test');
await run('F-04', { role: 'eic', url: '/eic/copyediting/23', expected: 'technical + layout ticks; status ready_for_publication only on the last tick' }, async (ctx) => {
    await page.goto(B + '/eic/copyediting/23'); let p = await props();
    must(ctx, p.manuscript.status === 'copyediting' && p.canPublish === false, 'precondition: ms 23 should be copyediting and not publishable');
    must(ctx, await page.ev(`document.querySelector('#chk-language_editing').disabled`), 'language_editing checkbox is not locked', 'UI/UX');
    await page.click('#chk-technical_formatting'); await sleep(900); p = await props();
    must(ctx, p.manuscript.status === 'copyediting', 'status changed before the last tick: ' + p.manuscript.status);
    await page.click('#chk-layout_compliance'); await page.waitFor(`document.body.innerText.length>0`, 1000); await sleep(1200); p = await props();
    must(ctx, p.manuscript.status === 'ready_for_publication' && p.canPublish === true, 'not ready after last tick: ' + p.manuscript.status + ' canPublish=' + p.canPublish);
});
await S('S-02', { role: 'eic', url: '/eic/copyediting/23', mockup: 'image14 (3.5 publish screen)', expected: 'files, validation checklist all done, publication form, new-issue card, Publish disabled with reason until complete' }, async (ctx) => {
    await page.goto(B + '/eic/copyediting/23'); const t = await everything();
    for (const s of ['publish-files', 'publish-checklist', 'publish-form', 'new-issue', 'publish-submit']) must(ctx, await exists(`[data-testid=${s}]`), s + ' missing', 'UI/UX');
    must(ctx, has(t, 'copyedited.docx') && has(t, 'copyedit-v2.pdf'), 'copyedited versions not listed in publish files');
    must(ctx, await page.ev(`document.querySelector('[data-testid=publish-submit]').disabled`), 'Publish enabled with an empty form', 'UI/UX');
}, { shotHeight: undefined });

// ---- F-05 .. F-07 ----------------------------------------------------------------------------------------------
await run('F-05', { role: 'eic', url: '/eic/copyediting/23', expected: 'Publish blocked with visible reason until issue/pages/date/PDF set; server rejects a renamed non-PDF' }, async (ctx) => {
    await page.goto(B + '/eic/copyediting/23');
    must(ctx, await page.ev(`document.querySelector('[data-testid=publish-submit]').disabled`), 'Publish not blocked on empty form');
    const reason = await page.ev(`document.querySelector('[data-testid=publish-reason]')?.innerText`);
    must(ctx, !!reason && reason.length > 5, 'no visible blocker reason: ' + reason, 'UI/UX');
    const issue = await page.ev(`[...document.querySelectorAll('#issue_id option')].find(o=>!o.disabled)?.value`);
    await page.select('#issue_id', issue); await setVal('#pages', '1-9'); await setVal('#published_at', yesterday);
    await sleep(200);
    must(ctx, await page.ev(`document.querySelector('[data-testid=publish-submit]').disabled`), 'Publish enabled without a final PDF');
    await page.upload('#final_pdf', [FX('not-a-pdf.pdf').replace(/\//g, '\\')]); await sleep(300);
    const dis = await page.ev(`document.querySelector('[data-testid=publish-submit]').disabled`);
    if (!dis) { await page.click('[data-testid=publish-submit]'); await sleep(1500); }
    const p = await props(); const t = await page.text();
    must(ctx, p.manuscript.status === 'ready_for_publication', 'renamed non-PDF was accepted: status ' + p.manuscript.status);
    must(ctx, !dis ? /pdf/i.test(await page.ev(`[...document.querySelectorAll('[role=alert]')].map(e=>e.innerText).join(' ')`)) : true, 'server rejection of non-PDF not visible to the user', 'UI/UX');
    ctx.note('submit disabled client-side after non-PDF pick: ' + dis);
});
await run('F-06', { role: 'eic', url: '/eic/copyediting/23', expected: 'inline new volume then new issue; the issue appears in the Issue select' }, async (ctx) => {
    await page.goto(B + '/eic/copyediting/23'); await page.ev(`document.querySelector('[data-testid=new-issue]').open=true`); await sleep(200);
    await setVal('#vol-number', '9'); await setVal('#vol-year', '2026'); await page.clickText('button', 'Add volume'); await sleep(1200);
    must(ctx, (await props()).volumes.some((v) => v.number === 9), 'new volume 9 not in volumes prop');
    await page.ev(`document.querySelector('[data-testid=new-issue]').open=true`);
    const vid = await page.ev(`[...document.querySelectorAll('#iss-volume option')].find(o=>o.textContent.includes('Vol. 9'))?.value`);
    must(ctx, !!vid, 'new volume not selectable in New issue form', 'UI/UX');
    await page.select('#iss-volume', vid); await setVal('#iss-number', '1'); await setVal('#iss-year', '2026'); await page.clickText('button', 'Add issue'); await sleep(1500);
    const labels = (await props()).issues.map((i) => i.label);
    must(ctx, labels.some((l) => l.includes('Vol. 9 No. 1')), 'issue Vol. 9 No. 1 not offered: ' + labels.join(' / '));
});
await run('F-07', { role: 'eic', url: '/eic/copyediting/23', expected: 'publish -> status published; visible on archive, article page, Book of Abstracts; PDF link downloads %PDF' }, async (ctx) => {
    await page.goto(B + '/eic/copyediting/23');
    const issue = await page.ev(`[...document.querySelectorAll('#issue_id option')].find(o=>o.textContent.includes('Vol. 9 No. 1'))?.value`);
    must(ctx, !!issue, 'new issue not in select');
    await page.select('#issue_id', issue); await setVal('#pages', '1-12'); await setVal('#published_at', yesterday);
    await page.upload('#final_pdf', [FX('final.pdf').replace(/\//g, '\\')]); await sleep(400);
    must(ctx, !(await page.ev(`document.querySelector('[data-testid=publish-submit]').disabled`)), 'Publish still disabled with a complete form');
    await page.click('[data-testid=publish-submit]'); await sleep(2500);
    let p = await props(); must(ctx, p.manuscript.status === 'published', 'status after publish: ' + p.manuscript.status);
    await guest('/archive'); let t = await everything(); must(ctx, has(t, 'Demo copyediting accepted'), 'published article missing from archive');
    await page.goto(B + '/articles/23'); t = await everything(); must(ctx, has(t, 'Demo copyediting accepted') && has(t, 'Zelda Walkauthor'), 'article page lacks title/author');
    await page.goto(B + '/book-of-abstracts'); t = await everything(); must(ctx, has(t, 'Demo copyediting accepted'), 'article missing from Book of Abstracts');
    const pdf = await page.ev(`fetch('/articles/23/pdf').then(async r=>({s:r.status,t:r.headers.get('content-type'),h:new TextDecoder().decode((await r.arrayBuffer()).slice(0,4))}))`);
    must(ctx, pdf.s === 200 && pdf.h === '%PDF' && /pdf/.test(pdf.t), 'PDF download: ' + JSON.stringify(pdf));
    fs.writeFileSync(`${PH}/evidence/data/F-07-pdf.json`, JSON.stringify(pdf));
});

// ---- public screens ----------------------------------------------------------------------------------------------
await S('S-07', { role: 'guest', url: '/book-of-abstracts', mockup: '3.x Book of Abstracts', expected: 'issues newest first, new article under Vol. 9 No. 1; 390px no overflow' }, async (ctx) => {
    await guest('/book-of-abstracts'); const t = await everything();
    must(ctx, await exists('[data-testid=book-of-abstracts]'), 'container missing', 'UI/UX');
    must(ctx, has(t, 'Demo copyediting accepted') && has(t, 'Demo research 2024 1'), 'expected published titles missing');
    must(ctx, await exists('#boa-issue-4'), 'issue heading for new issue (id 4) missing', 'UI/UX');
    LEAK.forEach((m) => must(ctx, !has(t, m), 'leak: ' + m));
    await mobile(page, ctx, 'S-07');
});
await S('S-08', { role: 'guest', url: '/archive', mockup: 'archive', expected: 'new article listed with issue; 390px no overflow' }, async (ctx) => {
    await guest('/archive'); const t = await everything();
    must(ctx, has(t, 'Demo copyediting accepted'), 'new article not on archive');
    LEAK.forEach((m) => must(ctx, !has(t, m), 'leak: ' + m));
    await mobile(page, ctx, 'S-08');
});
await S('S-09', { role: 'guest', url: '/articles/23', mockup: 'article page', expected: 'title, authors, abstract, PDF link, issue, no reviewer identity' }, async (ctx) => {
    await guest('/articles/23'); const t = await everything();
    must(ctx, has(t, 'Demo copyediting accepted') && has(t, 'Zelda Walkauthor') && has(t, 'A sample abstract'), 'title/author/abstract missing');
    must(ctx, await page.ev(`!![...document.querySelectorAll('a')].find(a=>a.href.includes('/articles/23/pdf'))`), 'PDF link missing', 'UI/UX');
    LEAK.forEach((m) => must(ctx, !has(t, m), 'leak: ' + m));
});

// ---- F-08 / S-10 ---------------------------------------------------------------------------------------------------
import { execSync } from 'node:child_process';
const dbNotes = (email) => JSON.parse(execSync(`php artisan tinker --execute="include '${PH}/../../../.claude-flow/walk/dbnotes.php';"`, { cwd: PH + '/../../..', encoding: 'utf8', env: { ...process.env, WALK_EMAIL: email } }).trim().split('\n').filter(Boolean).pop());
const NAMES = ['Reviewer Demo', 'Author Demo', 'Zelda Walkauthor', 'Sample Researcher', 'reviewer@example.test', 'author@example.test'];
await run('F-08', { role: 'author + reviewer', url: '/notifications', expected: 'each gets exactly one neutral Article published notification (DB + in-app list); no names or comment text' }, async (ctx) => {
    for (const [email, who] of [['author@example.test', 'author'], ['reviewer@example.test', 'reviewer']]) {
        await page.login(email); await page.goto(B + '/notifications'); const { auth, ...p } = await props();
        const list = (p.notifications?.data ?? p.notifications ?? []).filter((n) => n.title === 'Article published');
        must(ctx, list.length === 1, `${who}: ${list.length} "Article published" rows in the in-app list, expected 1`);
        const flat = JSON.stringify(list) + (await page.text());
        for (const m of ['Zelda Walkauthor', 'Sample Researcher']) must(ctx, !JSON.stringify(list).includes(m), `${who}: "${m}" in notification data`);
        const rows = dbNotes(email); must(ctx, rows.length === 1, `${who}: ${rows.length} Published notifications in DB, expected 1`);
        const d = JSON.stringify(rows[0] ?? {}); for (const m of NAMES) must(ctx, !d.includes(m), `${who}: DB notification data contains "${m}"`);
        must(ctx, /thank you/i.test(d) && !/comment|review text|recommend/i.test(d.replace(/Thank you for your contribution/i, '')), `${who}: DB notification is not the neutral thank-you: ${d}`);
        ctx.note(`${who}: list="${JSON.stringify(list.map((n) => [n.title, n.body, n.url]))}"`);
    }
});
await S('S-10', { role: 'author', url: '/notifications', mockup: 'notifications', expected: 'Article published row (neutral) with a working link' }, async (ctx) => {
    await page.login('author@example.test'); await page.goto(B + '/notifications'); const t = await everything();
    must(ctx, has(t, 'Article published'), 'Article published notification not listed');
    const n = ((await props()).notifications?.data ?? []).find((x) => x.title === 'Article published');
    must(ctx, !!n?.url, 'notification has no link');
    if (n?.url) must(ctx, (await status(n.url)) === 200, 'notification link does not open: ' + n.url);
    ctx.note('link=' + n?.url + ' body=' + n?.body);
});


await page.login('research_admin@example.test');
await run('F-09', { role: 'research_admin', url: '/admin/news', expected: 'create news item; it appears on Home' }, async (ctx) => {
    await page.goto(B + '/admin/news'); await setVal('#cf-title', 'Walk news item r1');
    if (await exists('#cf-excerpt')) await setVal('#cf-excerpt', 'Walk excerpt r1');
    await setVal('#cf-body', '<p>Walk news body r1</p>'); if (await exists('#cf-published_at')) await setVal('#cf-published_at', yesterday);
    await page.click('[data-testid=content-save]'); await sleep(1800);
    await guest('/'); const t = await everything(); must(ctx, has(t, 'Walk news item r1'), 'news item not on Home');
});
await page.login('research_admin@example.test');
await run('F-10', { role: 'research_admin', url: '/admin/pages', expected: 'script tag and onerror handler stored by staff are not rendered on the public page' }, async (ctx) => {
    await page.goto(B + '/admin/pages'); await setVal('#cf-title', 'Walk XSS page r1'); if (await exists('#cf-slug')) await setVal('#cf-slug', 'walk-xss-r1');
    await setVal('#cf-body', '<p>Safe walk text r1</p><script>window.__xss=1</script><img src="x" onerror="window.__xss=2"><a href="javascript:window.__xss=3">bad link</a>');
    if (await exists('#cf-published_at')) await setVal('#cf-published_at', yesterday);
    await page.click('[data-testid=content-save]'); await sleep(1800);
    await guest('/pages/walk-xss-r1'); await sleep(800);
    const t = await page.text(); const html = await page.ev(`document.querySelector('main')?.innerHTML ?? document.body.innerHTML`);
    const pageData = JSON.stringify((await props()).page);
    must(ctx, has(t, 'Safe walk text r1'), 'public page missing safe text (page not saved/published?)');
    must(ctx, !/<script/i.test(html) && !/onerror/i.test(html) && !/javascript:/i.test(html), 'rendered DOM keeps script/onerror/javascript:');
    must(ctx, !/<script/i.test(pageData) && !/onerror/i.test(pageData) && !/javascript:/i.test(pageData), 'Inertia page data keeps script/onerror/javascript: ' + pageData.slice(0, 160));
    must(ctx, (await page.ev('typeof window.__xss')) === 'undefined', 'injected script executed (window.__xss=' + (await page.ev('window.__xss')) + ')');
});
await run('F-11', { role: 'author + eic', url: '/admin/content', expected: '403 for both', allow: /status of 403/ }, async (ctx) => {
    for (const email of ['author@example.test', 'eic@example.test']) { await page.login(email); const s = await status('/admin/content'); must(ctx, s === 403, `${email} got ${s} on /admin/content`); const s2 = await status('/admin/news'); must(ctx, s2 === 403, `${email} got ${s2} on /admin/news`); }
    await page.goto(B + '/admin/content'); must(ctx, /403|forbidden|not authorized/i.test(await page.text()), 'no visible 403 page');
});
await run('F-12', { role: 'guest', url: '/archive /book-of-abstracts /articles/24 /articles/26', expected: 'copyediting ms 24 and future-dated ms 26 absent everywhere public, incl. related', allow: /status of 404/ }, async (ctx) => {
    const MARK = ['Demo copyediting in progress', 'Walk future dated article', 'Future Hidden Author', ...LEAK];
    await page.clearCookies();
    for (const path of ['/archive', '/book-of-abstracts', '/articles/20', '/articles/21', '/']) { await page.goto(B + path); const t = await everything(); MARK.forEach((m) => must(ctx, !has(t, m), `${path} leaks "${m}"`)); }
    for (const id of [24, 26, 25, 13, 14]) { const s = await status(`/articles/${id}`); must(ctx, s === 404, `/articles/${id} status ${s}, expected 404`); const s2 = await status(`/articles/${id}/pdf`); must(ctx, s2 === 404, `/articles/${id}/pdf status ${s2}`); }
    await page.goto(B + '/archive?q=future'); must(ctx, !has(await everything(), 'Walk future dated article'), 'archive search finds the future-dated article');
});
console.log('DONE', results.map((r) => r.id + ':' + r.result).join(' '));
cleanup();
process.exit(0);
