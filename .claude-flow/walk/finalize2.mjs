import fs from 'node:fs';
import { PH } from './lib.mjs';
const dir = import.meta.dirname + '/results/';
const over = {
 'S-01': { fail: 'UI/UX', add: 'vs image3: hero right card is a generic "ORD Journal" link card, not the current-issue cover card (Vol/Issue, article count, Read the issue); latest-article cards lack the subject chip; News & activities is empty ("No news yet") and Call for proposals is generic (no deadline/budget) because no data feeds them. Rest of layout, fonts (Plus Jakarta Sans + Source Serif 4) and 390px layout (no horizontal overflow) OK.' },
 'S-02': { fail: 'UI/UX', add: 'vs image4: copy bug "1 articles" (no singular), no "Current issue"/article-count badge row, no PDF chips per article, no Subject area filter group, no Past issues section; Year filter lists only 2026. Fonts and 390px layout OK.' },
 'S-03': { fail: 'UI/UX', add: 'vs image5: no Original research / subject / Open access chips, no Received/Accepted/Pages metadata row, no author affiliation line, no "In this issue" and "Related articles" sidebar cards, breadcrumb lacks "/ Vol. 1, Issue 1 (2026)". Several need extra article props (Developer). Fonts and 390px layout OK.' },
 'S-12': { fail: 'UI/UX', add: 'vs image21: Users and Activity are two separate pages instead of one screen with the activity log panel on the right; no All/Authors/Reviewers/PIs/Staff filter tabs, no Affiliation column, no "+ Add user" button.' },
};
const mine = ['S-01','S-02','S-03','S-12','S-13','S-14','S-15','S-16','S-17','S-18','S-19','F-16','F-17','F-18','F-19','F-20','F-21','F-22','F-23','F-24','F-26','F-27','F-28','F-29','F-30','F-31'];
const canon = ['T-01', ...Array.from({ length: 19 }, (_, i) => 'S-' + String(i + 1).padStart(2, '0')), ...Array.from({ length: 31 }, (_, i) => 'F-' + String(i + 1).padStart(2, '0'))];
const lineFor = (r) => `| ${r.id} | ${r.role} | ${r.url.replace(/\|/g, '/')} | ${r.mockup} | ${r.expected} | ${r.result} | ${r.console} | ${r.owner} | ${r.screenshot} |`;
const logFile = PH + '/02-BROWSER-LOG.md';
const text = fs.readFileSync(logFile, 'utf8'); const rows = {}; const header = [];
for (const l of text.split(/\r?\n/)) { const c = l.split('|').map((s) => s.trim()); if (/^[STF]-\d\d$/.test(c[1] || '')) rows[c[1]] = l; else if (l.trim()) header.push(l); }
for (const id of mine) { const r = JSON.parse(fs.readFileSync(dir + id + '.json', 'utf8')); const o = over[id];
    if (o) { const base = r.expected.split(' / FOUND:')[0]; const found = r.expected.includes(' / FOUND: ') ? r.expected.split(' / FOUND: ')[1] + '; ' : ''; r.expected = (base + ' / FOUND: ' + found + o.add).replace(/\|/g, '/'); if (r.result === 'passed') { r.result = 'failed'; r.owner = o.fail; } }
    fs.writeFileSync(dir + id + '.json', JSON.stringify(r, null, 1)); rows[id] = lineFor(r); }
const f25 = JSON.parse(fs.readFileSync(dir + 'F-25.json', 'utf8')); rows['F-25'] = lineFor(f25);
const out = header.join('\n') + '\n' + canon.filter((id) => rows[id]).map((id) => rows[id]).join('\n') + '\n';
fs.writeFileSync(logFile, out);
console.log(canon.filter((id) => rows[id]).length + ' rows in log');
