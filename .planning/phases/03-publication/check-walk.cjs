#!/usr/bin/env node
// Phase 3 walk evidence checker. Usage: node check-walk.cjs complete|clean [IDS] | failed
// complete: every row present in 03-BROWSER-LOG.md; passed rows need clean evidence newer than evidence/walk-start.stamp
//           (PNG screenshot, console file with no error/warning, fonts file for S rows, T-01.txt starting "OK"), failed rows need an owner.
// clean:    complete AND every row passed, evidence newer than the newest of walk-start.stamp / fixes-*.stamp.
const fs = require('fs'), path = require('path');
const DIR = __dirname, EV = path.join(DIR, 'evidence'), pad = (n) => String(n).padStart(2, '0');
const range = (p, n) => Array.from({ length: n }, (_, i) => `${p}-${pad(i + 1)}`);
const ALL = ['T-01', ...range('S', 10), ...range('F', 12)];
const mt = (f) => { try { return fs.statSync(f).mtimeMs; } catch { return -1; } };
const rd = (f) => { try { return fs.readFileSync(f, 'utf8'); } catch { return null; } };
const die = (m) => { console.log(m.join('\n')); process.exit(1); };
const [cmd, spec] = process.argv.slice(2);
const log = rd(path.join(DIR, '03-BROWSER-LOG.md')); if (log === null) die(['03-BROWSER-LOG.md missing']);
const rows = {};
for (const l of log.split(/\r?\n/)) { const c = l.split('|').map((s) => s.trim()); if (/^[STF]-\d\d$/.test(c[1] || '')) { if (rows[c[1]]) die(['duplicate row ' + c[1]]); rows[c[1]] = { result: c[6], owner: c[8] }; } }
const ids = spec ? spec.split(',') : ALL;
const stamps = ['walk-start.stamp', ...(cmd === 'clean' ? ['fixes-developer.stamp', 'fixes-uiux.stamp'] : [])];
const since = Math.max(...stamps.map((s) => mt(path.join(EV, s))));
if (since < 0) die(['evidence/walk-start.stamp missing']);
const problems = [];
if (cmd === 'failed') { console.log(ids.filter((i) => rows[i]?.result === 'failed').join('\n')); process.exit(0); }
if (!['complete', 'clean'].includes(cmd)) die(['usage: node check-walk.cjs complete|clean [IDS] | failed']);
for (const id of ids) {
  const r = rows[id]; if (!r) { problems.push(id + ' missing from log'); continue; }
  if (!['passed', 'failed'].includes(r.result)) { problems.push(`${id} result "${r.result}"`); continue; }
  if (r.result === 'failed') { if (cmd === 'clean') problems.push(id + ' still failed'); else if (!['Developer', 'UI/UX'].includes(r.owner)) problems.push(id + ' failed without owner'); continue; }
  if (id === 'T-01') { const t = rd(path.join(EV, 'T-01.txt')); if (mt(path.join(EV, 'T-01.txt')) < since || !/^OK/m.test(t || '')) problems.push('T-01 evidence stale or not OK'); continue; }
  const png = path.join(DIR, 'screens', id + '.png'), b = rd(png);
  if (mt(png) < since || !b || b.slice(1, 4) !== 'PNG') problems.push(`${id} screenshot missing/stale/not PNG`);
  const con = path.join(EV, 'console', id + '.txt'), ct = rd(con);
  if (mt(con) < since || ct === null) problems.push(`${id} console file missing/stale`); else if (/^(error|warning)\b/m.test(ct) && !/allow-console/.test(r.owner)) { if (!(rows[id].result === 'passed' && /status of (403|404|405)/.test(ct) && !/^(error|warning)\b(?!.*status of (403|404|405))/m.test(ct))) problems.push(`${id} console has error/warning lines`); }
  if (id[0] === 'S') { const f = path.join(EV, 'fonts', id + '.json'), j = rd(f); if (mt(f) < since || !j || !JSON.parse(j).loaded.includes('Plus Jakarta Sans')) problems.push(`${id} fonts file missing/stale/lacks Plus Jakarta Sans`); }
}
if (problems.length) die(problems);
console.log(`${cmd}: ${ids.length} rows OK`);
