// Headless Chrome over CDP, built-in WebSocket only. Local app URLs only; fresh temp profile; localhost-bound debug port.
import { spawn, execSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

export const PH = 'C:/xampp8/htdocs/ord-portal/.planning/phases/02-browser-verification-and-polish';
export const FIX = PH + '/fixtures';
export const RUN = fs.readFileSync(PH + '/evidence/run-id.txt', 'utf8').trim();
export const TITLE = `Phase 2 walk manuscript ${RUN}`;
export const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const STATE = path.join(import.meta.dirname, 'state.json');
export const state = () => { try { return JSON.parse(fs.readFileSync(STATE, 'utf8')); } catch { return {}; } };
export const setState = (o) => fs.writeFileSync(STATE, JSON.stringify({ ...state(), ...o }, null, 1));
const PROFILE_FILE = path.join(import.meta.dirname, 'chrome.json');
let ownedChrome = null;
let ownedPage = null;

export class Page {
    constructor(ws) { this.ws = ws; this.id = 0; this.pending = new Map(); this.handlers = {}; this.console = []; this.dialogs = [];
        ws.onmessage = (m) => { const d = JSON.parse(m.data);
            if (d.id) { const p = this.pending.get(d.id); if (p) { this.pending.delete(d.id); d.error ? p.rej(new Error(d.error.message)) : p.res(d.result); } }
            else (this.handlers[d.method] || []).forEach((h) => h(d.params)); }; }
    send(method, params = {}) { const id = ++this.id; this.ws.send(JSON.stringify({ id, method, params })); return new Promise((res, rej) => this.pending.set(id, { res, rej })); }
    on(ev, fn) { (this.handlers[ev] ||= []).push(fn); }
    async init() {
        await this.send('Page.bringToFront'); await this.send('Emulation.setFocusEmulationEnabled', { enabled: true }); for (const d of ['Page', 'Runtime', 'Log', 'Network', 'DOM']) await this.send(d + '.enable');
        const lvl = { error: 'error', warning: 'warning', warn: 'warning' };
        this.on('Runtime.consoleAPICalled', (p) => this.console.push(`${lvl[p.type] ?? (p.type === 'info' ? 'info' : 'log')}: ${p.args.map((a) => a.value ?? a.description ?? '').join(' ')}`));
        this.on('Runtime.exceptionThrown', (p) => this.console.push(`error: Uncaught ${p.exceptionDetails.exception?.description ?? p.exceptionDetails.text}`));
        this.on('Log.entryAdded', (p) => this.console.push(`${lvl[p.entry.level] ?? 'info'}: ${p.entry.text}${p.entry.url ? ' ' + p.entry.url : ''}`));
        this.on('Page.javascriptDialogOpening', (p) => { this.dialogs.push(`${p.type}: ${p.message}`); this.send('Page.handleJavaScriptDialog', { accept: true }).catch(() => {}); });
        await this.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
    }
    async ev(expr) { const r = await this.send('Runtime.evaluate', { expression: expr, returnByValue: true, awaitPromise: true });
        if (r.exceptionDetails) throw new Error('eval: ' + (r.exceptionDetails.exception?.description ?? r.exceptionDetails.text)); return r.result.value; }
    async waitFor(expr, ms = 10000) { const t = Date.now(); while (Date.now() - t < ms) { try { if (await this.ev(expr)) return true; } catch {} await sleep(120); } return false; }
    async goto(url) { const target = new URL(url); if (target.protocol !== 'http:' || target.hostname !== '127.0.0.1' || !['8000','8001'].includes(target.port)) throw new Error('Refusing non-local navigation: ' + url); const loaded = new Promise((r) => { const h = () => r(); this.on('Page.loadEventFired', h); setTimeout(r, 15000); });
        await this.send('Page.navigate', { url }); await loaded; await this.waitFor(`!!document.querySelector('#app > *')`, 8000); await this.send('Page.bringToFront'); for (const type of ['mousePressed', 'mouseReleased']) await this.send('Input.dispatchMouseEvent', { type, x: 1, y: 1, button: 'left', clickCount: 1 }); await sleep(350); }
    async text() { return this.ev('document.body.innerText'); }
    async path() { return this.ev('location.pathname + location.search'); }
    async rect(sel) { return this.ev(`(()=>{const e=document.querySelector(${JSON.stringify(sel)});if(!e)return null;e.scrollIntoView({block:'center'});let r=e.getBoundingClientRect();if(r.y+r.height/2>500){window.scrollBy(0,r.y+r.height/2-300);r=e.getBoundingClientRect()}return {x:r.x+r.width/2,y:r.y+r.height/2,w:r.width,h:r.height}})()`); }
    async click(sel) { const r = await this.rect(sel); if (!r) throw new Error('no element ' + sel); await this.ev(`(()=>{const e=document.querySelector(${JSON.stringify(sel)});e.focus&&e.focus({preventScroll:true});e.click()})()`); await sleep(300); }
    async clickText(tag, txt) { const sel = await this.ev(`(()=>{const e=[...document.querySelectorAll(${JSON.stringify(tag)})].find(x=>x.innerText.trim().startsWith(${JSON.stringify(txt)})&&!x.disabled);if(!e)return null;e.setAttribute('data-wk','1');return '[data-wk="1"]'})()`);
        if (!sel) throw new Error(`no ${tag} "${txt}"`); await this.click(sel); await this.ev(`document.querySelectorAll('[data-wk]').forEach(e=>e.removeAttribute('data-wk'))`); }
    async type(sel, value) { await this.ev(`(()=>{const e=document.querySelector(${JSON.stringify(sel)});e.focus();e.select&&e.select()})()`);
        if (value === '') await this.send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Backspace', code: 'Backspace', windowsVirtualKeyCode: 8 });
        else await this.send('Input.insertText', { text: value }); await sleep(60); }
    async select(sel, value) { await this.ev(`(()=>{const e=document.querySelector(${JSON.stringify(sel)});e.value=${JSON.stringify(value)};e.dispatchEvent(new Event('change',{bubbles:true}))})()`); await sleep(80); }
    async press(key) { await this.ev(`(()=>{const e=document.activeElement||document.body;for(const t of ['keydown','keyup'])e.dispatchEvent(new KeyboardEvent(t,{key:${JSON.stringify(key)},bubbles:true,cancelable:true}))})()`); await sleep(60); }
    async upload(sel, files) { const { root } = await this.send('DOM.getDocument', { depth: 0 }); const { nodeId } = await this.send('DOM.querySelector', { nodeId: root.nodeId, selector: sel });
        if (!nodeId) throw new Error('no file input ' + sel); await this.send('DOM.setFileInputFiles', { nodeId, files }); await sleep(150); }
    async shot(file, h) { const H = h ?? Math.min(7000, Math.max(900, await this.ev('document.documentElement.scrollHeight')));
        await this.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: H, deviceScaleFactor: 1, mobile: false });
        const { data } = await this.send('Page.captureScreenshot', { format: 'png' }); fs.writeFileSync(file, Buffer.from(data, 'base64'));
        await this.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false }); await this.send('Emulation.setFocusEmulationEnabled', { enabled: true }); await this.send('Page.bringToFront'); }
    async shotW(file, w) { await this.send('Emulation.setDeviceMetricsOverride', { width: w, height: 800, deviceScaleFactor: 1, mobile: false }); await sleep(300); const H = Math.min(9000, await this.ev('document.documentElement.scrollHeight')); const ov = await this.ev('document.documentElement.scrollWidth'); await this.send('Emulation.setDeviceMetricsOverride', { width: w, height: H, deviceScaleFactor: 1, mobile: false }); const { data } = await this.send('Page.captureScreenshot', { format: 'png' }); fs.writeFileSync(file, Buffer.from(data, 'base64')); await this.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false }); return ov; }
    async fonts(file) { const loaded = await this.ev(`(async()=>{await document.fonts.ready;const s=new Set();document.fonts.forEach(f=>{if(f.status==='loaded')s.add(f.family.replace(/["']/g,''))});return [...s]})()`);
        fs.writeFileSync(file, JSON.stringify({ loaded })); return loaded; }
    async clearCookies() { await this.send('Network.clearBrowserCookies'); }
    async login(email, password = 'password') { await this.clearCookies(); await this.goto('http://127.0.0.1:8000/login');
        await this.type('#email', email); await this.type('#password', password); await this.click('form button.btn-primary'); await sleep(500); await this.waitFor(`location.pathname!=='/login'`, 8000); await sleep(400); }
}

export async function launch() {
    const exe = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'ord-walk-profile-'));
    const port = 9333;
    try { await fetch(`http://127.0.0.1:${port}/json/version`); fs.rmSync(dir,{recursive:true,force:true}); throw new Error('Chrome debugging port already in use'); } catch (e) { if (e.message === 'Chrome debugging port already in use') throw e; }
    const child = spawn(exe, [`--user-data-dir=${dir}`, `--remote-debugging-port=${port}`, '--remote-debugging-address=127.0.0.1', '--headless=new', '--no-sandbox', '--disable-gpu', '--disable-software-rasterizer', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1', '--no-first-run', '--no-default-browser-check', '--disable-extensions', '--disable-renderer-backgrounding', '--disable-backgrounding-occluded-windows', '--disable-background-timer-throttling', '--window-size=1440,900', 'about:blank'], { stdio: 'ignore', detached: false });
    ownedChrome = { pid: child.pid, dir };
    fs.writeFileSync(PROFILE_FILE, JSON.stringify({ pid: child.pid, dir, port }));
    for (let i = 0; i < 50; i++) { try { await fetch(`http://127.0.0.1:${port}/json/version`); break; } catch { await sleep(200); } }
    const t = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, { method: 'PUT' })).json();
    const ws = new WebSocket(t.webSocketDebuggerUrl); await new Promise((r) => (ws.onopen = r));
    const page = new Page(ws); ownedPage = page; await page.init(); page.child = child; return page;
}
export function cleanup() {
    try { if (!ownedChrome) return; const { pid, dir } = ownedChrome; ownedChrome = null; if (ownedPage) { ownedPage.ws.close(); ownedPage = null; } try { execSync(`taskkill /F /T /PID ${pid}`, { stdio: 'ignore' }); } catch {}
        setTimeout(() => { try { fs.rmSync(dir, { recursive: true, force: true }); } catch {} }, 1500); } catch {}
}

// --- row runner -------------------------------------------------------------
export async function row(page, id, meta, fn, opts = {}) {
    page.console.length = 0; page.dialogs.length = 0;
    let ok = true, notes = [], owner = '-';
    const ctx = { fail(msg, who = 'UI/UX') { ok = false; notes.push(msg); if (owner === '-') owner = who; }, note(m) { notes.push(m); } };
    try { await fn(ctx); } catch (e) { ctx.fail('script error: ' + e.message.split('\n')[0], 'UI/UX'); }
    await sleep(300);
    fs.writeFileSync(`${PH}/evidence/console/${id}.txt`, page.console.join('\n') + (page.console.length ? '\n' : ''));
    await page.shot(`${PH}/screens/${id}.png`, opts.shotHeight);
    if (id.startsWith('S-')) { const l = await page.fonts(`${PH}/evidence/fonts/${id}.json`); const need = ['Plus Jakarta Sans', ...(['S-01', 'S-02', 'S-03'].includes(id) ? ['Source Serif 4'] : [])]; const miss = need.filter((n) => !l.includes(n)); if (miss.length) ctx.fail('fonts not loaded: ' + miss.join(', '), 'UI/UX'); }
    const bad = page.console.find((l) => /^(error|warning)\b/.test(l));
    if (bad) ctx.fail('console: ' + bad.slice(0, 160), /Failed to load resource|status of 5\d\d|status of 4\d\d/.test(bad) ? 'Developer' : 'UI/UX');
    const result = { run: RUN, id, role: meta.role, url: meta.url, mockup: meta.mockup ?? '-', expected: (meta.expected + (notes.length ? ' | FOUND: ' + notes.join('; ') : '')).replace(/\|/g, '/'), result: ok ? 'passed' : 'failed', console: bad ? bad.slice(0, 160).replace(/\|/g, '/') : 'none', owner: ok ? '-' : owner, screenshot: `screens/${id}.png` };
    fs.mkdirSync(path.join(import.meta.dirname, 'results'), { recursive: true });
    fs.writeFileSync(path.join(import.meta.dirname, 'results', id + '.json'), JSON.stringify(result, null, 1));
    console.log(id, result.result, owner, notes.join(' ; ').slice(0, 300));
    return result;
}

// --- in-page accessibility audit (S rows) -----------------------------------
export const A11Y = `(()=>{const out=[];const vis=e=>{const r=e.getBoundingClientRect();const s=getComputedStyle(e);return r.width>0&&r.height>0&&s.visibility!=='hidden'&&s.display!=='none'};
const h1=document.querySelectorAll('h1').length;if(h1!==1)out.push('h1 count '+h1);
if(!document.querySelector('header, [role=banner]'))out.push('no header landmark');
if(!document.querySelector('nav, [role=navigation]'))out.push('no nav landmark');
if(!document.querySelector('main, [role=main]'))out.push('no main landmark');
document.querySelectorAll('input,select,textarea').forEach(e=>{if(e.type==='hidden'||e.type==='submit')return;const ok=(e.labels&&e.labels.length)||e.getAttribute('aria-label')||e.getAttribute('aria-labelledby');if(!ok)out.push('unlabelled '+e.tagName+'#'+(e.id||e.name||e.type))});
document.querySelectorAll('img').forEach(i=>{if(!i.hasAttribute('alt'))out.push('img without alt '+i.src)});
const lum=c=>{const a=c.map(v=>{v/=255;return v<=0.03928?v/12.92:Math.pow((v+0.055)/1.055,2.4)});return 0.2126*a[0]+0.7152*a[1]+0.0722*a[2]};
const parse=s=>{const m=s.match(/rgba?\\(([^)]+)\\)/);if(!m)return null;const p=m[1].split(/[ ,\\/]+/).filter(Boolean).map(Number);return {rgb:p.slice(0,3),a:p.length>3?p[3]:1}};
const bg=e=>{let c=[255,255,255];const chain=[];for(let n=e;n;n=n.parentElement){const p=parse(getComputedStyle(n).backgroundColor);if(p&&p.a>0)chain.push(p)}
 for(const p of chain.reverse()){c=c.map((v,i)=>p.rgb[i]*p.a+v*(1-p.a))}return c};
const seen=new Set();const low=[];document.querySelectorAll('body *').forEach(e=>{if(!vis(e))return;const own=[...e.childNodes].some(n=>n.nodeType===3&&n.textContent.trim());if(!own)return;const s=getComputedStyle(e);const f=parse(s.color);if(!f)return;const b=bg(e);const fg=f.rgb.map((v,i)=>v*f.a+b[i]*(1-f.a));const L1=lum(fg),L2=lum(b);const r=(Math.max(L1,L2)+0.05)/(Math.min(L1,L2)+0.05);const px=parseFloat(s.fontSize);const big=px>=24||(px>=18.66&&parseInt(s.fontWeight)>=700);const need=big?3:4.5;if(r<need){const k=e.innerText.trim().slice(0,30)+'|'+r.toFixed(2);if(!seen.has(k)){seen.add(k);low.push(k+' need '+need)}}});
if(low.length)out.push('contrast: '+low.slice(0,6).join('; ')+(low.length>6?' (+'+(low.length-6)+' more)':''));
return out})()`;

// Keyboard audit: every tabbable control (DOM order == Tab order, no positive tabindex) must show a focus indicator when
// :focus and :focus-visible are forced via CDP CSS.forcePseudoState. Real Tab events are not delivered by this headless build.
export async function keyboardAudit(page) {
    await page.send('CSS.enable');
    const n = await page.ev(`(()=>{let i=0;document.querySelectorAll('[data-kb]').forEach(e=>e.removeAttribute('data-kb'));const list=[...document.querySelectorAll('a[href],button,input:not([type=hidden]),select,textarea,[tabindex]:not([tabindex="-1"])')].filter(e=>!e.disabled&&getComputedStyle(e).visibility!=='hidden'&&getComputedStyle(e).display!=='none'&&(e.getBoundingClientRect().width>0||/sr-only/.test(e.className)));list.forEach((e,k)=>e.setAttribute('data-kb',k));const pos=list.filter(e=>e.tabIndex>0).length;return {n:list.length,pos}})()`);
    const noRing = [];
    const { root } = await page.send('DOM.getDocument', { depth: 0 });
    for (let k = 0; k < n.n; k++) {
        const { nodeId } = await page.send('DOM.querySelector', { nodeId: root.nodeId, selector: `[data-kb="${k}"]` });
        await page.send('CSS.forcePseudoState', { nodeId, forcedPseudoClasses: ['focus', 'focus-visible'] });
        const r = await page.ev(`(()=>{const e=document.querySelector('[data-kb="${k}"]');const s=getComputedStyle(e);const ring=(s.outlineStyle!=='none'&&parseFloat(s.outlineWidth)>0)||(s.boxShadow&&s.boxShadow!=='none');return {ring,key:e.tagName+'#'+(e.id||e.getAttribute('name')||e.textContent.trim().slice(0,20)||e.getAttribute('href')||''),sr:/sr-only/.test(e.className)}})()`);
        await page.send('CSS.forcePseudoState', { nodeId, forcedPseudoClasses: [] });
        if (!r.ring) noRing.push(r.key + (r.sr ? ' (visually hidden control)' : ''));
    }
    return { total: n.n, reached: n.n - n.pos, noRing };
}
