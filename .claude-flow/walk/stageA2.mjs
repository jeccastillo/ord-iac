import { launch, cleanup, row } from './lib.mjs';
import { B, sAudit } from './common.mjs';
const page = await launch();
try { await row(page, 'S-04', { role: 'guest', url: '/login', mockup: 'image6', expected: 'Login screen matches mockup 1.4, labelled fields, one h1, landmarks, keyboard focus ring, fonts' }, async (ctx) => { await page.goto(B + '/login'); await sAudit(page, ctx); });
} finally { cleanup(); setTimeout(() => process.exit(0), 300); }
