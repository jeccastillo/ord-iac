import { launch, cleanup, row, sleep } from './lib.mjs';
const page = await launch();
const B1 = 'http://127.0.0.1:8001';
try {
    await row(page, 'F-25', { role: 'guest', url: B1 + '/login', expected: 'port 8001 /login shows both SSO buttons, keyboard reachable with visible focus ring; redirect URLs return 302 to accounts.google.com and login.microsoftonline.com' }, async (ctx) => {
        await page.goto(B1 + '/login');
        const t = await page.text();
        for (const label of ['Continue with iACADEMY Google', 'Continue with iACADEMY Microsoft']) if (!t.includes(label)) ctx.fail('missing button: ' + label);
        const kb = await page.ev(`(()=>{const links=[...document.querySelectorAll('a')].filter(a=>/Continue with iACADEMY/.test(a.innerText));return links.map(a=>({t:a.innerText.trim(),href:a.getAttribute('href'),tab:a.tabIndex}))})()`);
        ctx.note('buttons: ' + JSON.stringify(kb));
        await page.send('CSS.enable'); const { root } = await page.send('DOM.getDocument', { depth: 0 });
        await page.ev(`[...document.querySelectorAll('a')].filter(a=>/Continue with iACADEMY/.test(a.innerText)).forEach((a,i)=>a.setAttribute('data-sso',i))`);
        for (let i = 0; i < 2; i++) { const { nodeId } = await page.send('DOM.querySelector', { nodeId: root.nodeId, selector: `[data-sso="${i}"]` }); if (!nodeId) { ctx.fail('sso link ' + i + ' missing'); continue; }
            await page.send('CSS.forcePseudoState', { nodeId, forcedPseudoClasses: ['focus', 'focus-visible'] });
            const ring = await page.ev(`(()=>{const s=getComputedStyle(document.querySelector('[data-sso="${i}"]'));return (s.outlineStyle!=='none'&&parseFloat(s.outlineWidth)>0)||(s.boxShadow!=='none')})()`);
            await page.send('CSS.forcePseudoState', { nodeId, forcedPseudoClasses: [] }); if (!ring) ctx.fail('no focus ring on SSO link ' + i); }
        for (const [p, host] of [['google', 'accounts.google.com'], ['microsoft', 'login.microsoftonline.com']]) {
            const r = await fetch(`${B1}/auth/${p}/redirect`, { redirect: 'manual' }); const loc = r.headers.get('location') ?? '';
            if (r.status !== 302 || !loc.includes(host)) ctx.fail(`${p} redirect: ${r.status} ${loc.slice(0, 60)}`, 'Developer'); else ctx.note(`${p} -> 302 ${host}`);
        }
    });
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
