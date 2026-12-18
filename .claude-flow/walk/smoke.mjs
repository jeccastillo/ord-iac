import { launch, cleanup, sleep, A11Y, keyboardAudit } from './lib.mjs';
const B = 'http://127.0.0.1:8000';
const page = await launch();
const check = async (label, url) => { page.console.length = 0; await page.goto(B + url); const a = await page.ev(A11Y); const k = await keyboardAudit(page); const bad = page.console.filter((l) => /^(error|warning)/.test(l));
  console.log(label, url, JSON.stringify({ a11y: a, kbMiss: k.noRing, console: bad, h1: await page.ev(`document.querySelector('h1')?.innerText`) })); };
try {
  await page.clearCookies();
  for (const u of ['/login', '/register', '/forgot-password', '/', '/archive', '/articles/15']) await check('guest', u);
  await page.login('author@example.test'); for (const u of ['/author', '/author/manuscripts/create', '/author/manuscripts/12']) await check('author', u);
  await page.clearCookies(); await page.login('eic@example.test'); for (const u of ['/eic/manuscripts/7', '/eic/manuscripts/6']) await check('eic', u);
  await page.clearCookies(); await page.login('reviewer@example.test'); await page.goto(B + '/reviewer'); const href = await page.ev(`document.querySelector('a[href*="/reviewer/assignments/"]')?.getAttribute('href')`); if (href) await check('reviewer', href);
  await page.clearCookies(); await page.login('research_admin@example.test'); await check('admin', '/admin/users'); await check('admin', '/admin/users?role=author');
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
