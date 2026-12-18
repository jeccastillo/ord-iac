import fs from 'node:fs';
import { PH } from './lib.mjs';
const dir = import.meta.dirname + '/results/';
const load = (id) => JSON.parse(fs.readFileSync(dir + id + '.json', 'utf8'));
const over = {
 'S-04': { fail: 'UI/UX', add: 'Login page has no header and no nav landmark (only aside/main); visually matches mockup 1.4 except the Google/Microsoft buttons, which are hidden on 8000 because SSO is not configured (F-24).' },
 'S-05': { fail: 'UI/UX', add: 'vs image7: stat labels read "Active/In review" not "Active submissions/In peer review"; featured card lacks the "ORD-ART-… · Submitted date" line and the "No action needed from you" info strip; table has no ID column (ID needs a backend field).' },
 'S-06': { fail: 'UI/UX', add: 'Keywords text input has no visible focus ring (outline-none inside a wrapper with no focus-within style). Panels 2 and 3 could not be reached because the Subject area select has no options (see F-06, Developer). Authors card with the corresponding author from image8 is absent.' },
 'S-07': { fail: 'UI/UX', add: 'Walk manuscript missing (blocked by F-06); audited seeded major_revisions. vs image9: no "Revisions required … by DATE" banner, no Reviewer 1/Reviewer 2/Editor comments tabs, no Decision letter card, revision upload sits in the left column, status history empty. Reviewer comments to authors and a decision deadline are not in the author props (Developer).' },
 'S-08': { fail: 'UI/UX', add: 'Seeded under_desk_review audited (walk manuscript missing). vs image10: no article-type/subject chips above the title, no Manuscript ID/Received/Keywords block on the right, header badge shows the status instead of "Received n days ago", comment visibility is a select not the segmented control, reviewers list lacks the invited/accepted state.' },
 'S-10': { fail: 'UI/UX', add: 'Seeded assignment audited (assigned on awaiting_reviewers sample). The "Recommendation" fieldset legend renders on top of the card border instead of inside the card (fieldset/legend layout bug); image12 also shows a "Request extension" button and "Last saved" line that are absent.' },
 'S-11': { fail: 'UI/UX', add: 'Seeded under_review audited (walk manuscript missing; no reviews exist). vs image13: no per-reviewer score table (originality/method/clarity/literature/average/recommends), no comment tabs, no "n of n reviews in" badge, no Revision deadline field, button reads "Send decision" not "Release decision".' },
 'S-09': { pass: true, add: 'Matches image11 structure (header, metrics, assignments table). Not in the Phase 1 contract and absent: the "New review invitation" card with Accept/Decline and the turnaround/active metrics.' },
};
const ids = ['S-04','S-05','S-06','S-07','S-08','S-09','S-10','S-11','F-01','F-02','F-03','F-04','F-05','F-06','F-07','F-08','F-09','F-10','F-11','F-12','F-13','F-14','F-15','F-25'];
let out = '# Phase 2 browser log (run r1)\n\nWalk method: headless Google Chrome driven over the Chrome DevTools Protocol by `.claude-flow/walk/*.mjs` (temporary profile, local app only). Rows S-04..S-11, F-01..F-15 and F-25 (F-16..F-24, F-26..F-31 and S-01..S-03, S-12..S-19 belong to later plans).\n\n| ID | role | URL | mockup | expected | result | console | owner | screenshot |\n|---|---|---|---|---|---|---|---|---|\n';
for (const id of ids) {
    const r = load(id); const o = over[id];
    if (o) { r.expected = (r.expected.split(' / FOUND:')[0] + ' / FOUND: ' + (r.expected.includes(' / FOUND:') ? r.expected.split(' / FOUND: ')[1] + '; ' : '') + o.add).replace(/\|/g, '/'); if (o.fail && r.result === 'passed') { r.result = 'failed'; r.owner = o.fail; } if (o.fail && r.result === 'failed' && r.owner === '-') r.owner = o.fail; if (o.fail && id === 'S-06') r.owner = 'UI/UX'; }
    fs.writeFileSync(dir + id + '.json', JSON.stringify(r, null, 1));
    out += `| ${r.id} | ${r.role} | ${r.url.replace(/\|/g, '/')} | ${r.mockup} | ${r.expected} | ${r.result} | ${r.console} | ${r.owner} | ${r.screenshot} |\n`;
}
fs.writeFileSync(PH + '/02-BROWSER-LOG.md', out);
console.log(out.split('\n').filter((l) => l.startsWith('| ')).map((l) => l.split('|').map((s) => s.trim()).filter((_, i) => [1, 6, 7, 8].includes(i)).join(' ')).join('\n'));
