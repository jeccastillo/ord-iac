// Updates the rows produced by rewalk.mjs in 02-BROWSER-LOG.md in place (no duplicates). Optional manual notes: manual-r2.json {ID: {add, fail:'UI/UX'|'Developer'}} for mockup comparison findings.
import fs from 'node:fs';
import { PH, RUN } from './lib.mjs';
const dir = import.meta.dirname + '/results/';
const manualFile = import.meta.dirname + `/manual-${RUN}.json`;
const manual = fs.existsSync(manualFile) ? JSON.parse(fs.readFileSync(manualFile, 'utf8')) : {};
const ids = [...Array.from({ length: 8 }, (_, i) => 'S-' + String(i + 4).padStart(2, '0')), ...Array.from({ length: 15 }, (_, i) => 'F-' + String(i + 1).padStart(2, '0'))];
const logFile = PH + '/02-BROWSER-LOG.md'; const lines = fs.readFileSync(logFile, 'utf8').split(/\r?\n/);
const lineFor = (r) => `| ${r.id} | ${r.role} | ${r.url.replace(/\|/g, '/')} | ${r.mockup} | ${r.expected} | ${r.result} | ${r.console} | ${r.owner} | ${r.screenshot} |`;
const out = lines.map((l) => { const id = (l.split('|')[1] || '').trim(); if (!ids.includes(id)) return l; const r = JSON.parse(fs.readFileSync(dir + id + '.json', 'utf8')); if (r.run !== RUN) throw new Error(`Stale result for ${id}: ${r.run ?? 'no run id'}`); const m = manual[id];
    if (id.startsWith('S-') && (!m || typeof m.add !== 'string' || !m.add.trim())) { r.result = 'failed'; r.owner = 'UI/UX'; r.expected += ' / Mockup comparison not yet recorded for this run'; }
    if (m) { r.expected = (r.expected + ' / ' + m.add).replace(/\|/g, '/'); if (m.fail) { r.result = 'failed'; if (r.owner === '-') r.owner = m.fail; } else if (m.unverified) { r.result = 'unverified'; r.owner = '-'; } } fs.writeFileSync(dir + id + '.json', JSON.stringify(r, null, 1)); return lineFor(r); });
fs.writeFileSync(logFile, out.join('\n'));
console.log(ids.map((id) => { const r = JSON.parse(fs.readFileSync(dir + id + '.json', 'utf8')); return `${id} ${r.result} ${r.owner}`; }).join('\n'));
