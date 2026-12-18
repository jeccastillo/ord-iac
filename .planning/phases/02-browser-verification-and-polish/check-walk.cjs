#!/usr/bin/env node
// Phase 2 browser-walk evidence checker (planning artifact, read by the plan gates).
// Usage (from any cwd):
//   node check-walk.cjs complete [IDS]   each row present; passed with clean evidence, or failed with owner UI/UX|Developer.
//                                        Evidence must be newer than evidence/walk-start.stamp.
//   node check-walk.cjs clean [IDS]      each row passed with clean evidence newer than the LAST FIX
//                                        (newest of walk-start.stamp, fixes-developer.stamp, fixes-uiux.stamp).
//   node check-walk.cjs failed           print failed row IDs (T-01 first, then S, then F)
//   node check-walk.cjs fixes <Developer|UI/UX> [runtime]
//                                        the first 8 failed rows of that owner (T-01 first) each have a fix note
//                                        (Developer: plus a failing-first run). "runtime" limits the check to rows whose
//                                        evidence shows console errors or missing fonts. On success with at least one
//                                        fixed row it writes evidence/fixes-<owner>.stamp (the last-fix time).
// IDS: comma list of IDs or ranges, e.g. S-04..S-11,F-01..F-15,T-01. Default: all 51 rows.
// Accepted risk (Architect): evidence files are written by the project's own agents and could be hand-made;
// a person spot-checks screenshots at the end of the phase. Only PNG signatures and timestamps are checked here.
const fs = require('fs');
const path = require('path');

const DIR = __dirname;
const LOG = path.join(DIR, '02-BROWSER-LOG.md');
const EV = path.join(DIR, 'evidence');
const pad = (n) => String(n).padStart(2, '0');
const range = (p, a, b) => Array.from({ length: b - a + 1 }, (_, i) => `${p}-${pad(a + i)}`);
const ALL = ['T-01', ...range('S', 1, 19), ...range('F', 1, 31)]; // T-01 first: always inside the fix cap
const SERIF = ['S-01', 'S-02', 'S-03'];
const OWNERS = ['UI/UX', 'Developer'];
const CAP = 8;
const PNG = Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]);
const stampFile = (owner) => path.join(EV, owner === 'Developer' ? 'fixes-developer.stamp' : 'fixes-uiux.stamp');

function fail(msgs) { console.log(msgs.join('\n')); process.exit(1); }
function mtime(f) { try { return fs.statSync(f).mtimeMs; } catch { return -1; } }
function read(f) { try { return fs.readFileSync(f, 'utf8'); } catch { return null; } }
function isPng(f) { try { const b = Buffer.alloc(8); const fd = fs.openSync(f, 'r'); fs.readSync(fd, b, 0, 8, 0); fs.closeSync(fd); return b.equals(PNG); } catch { return false; } }

function parseIds(spec) {
    if (!spec) return ALL;
    const out = [];
    for (const part of spec.split(',')) {
        const m = part.trim().match(/^([STF])-(\d\d)(?:\.\.\1-(\d\d))?$/);
        if (!m) fail([`bad id spec: ${part}`]);
        out.push(...range(m[1], +m[2], +(m[3] || m[2])));
    }
    return out;
}

function rows() {
    const text = read(LOG);
    if (text === null) fail([`log missing: ${LOG}`]);
    const r = {};
    for (const line of text.split(/\r?\n/)) {
        const c = line.split('|').map((s) => s.trim());
        if (!/^[STF]-\d\d$/.test(c[1] || '')) continue;
        if (r[c[1]]) fail([`duplicate row ${c[1]}`]);
        r[c[1]] = { id: c[1], result: c[6], console: c[7], owner: c[8] };
    }
    return r;
}

// Evidence for one row; every file must be at least as new as `since`.
// clean = no console error/warning lines, required fonts loaded, test OK.
function evidence(id, since) {
    const problems = [];
    let clean = true;
    if (id === 'T-01') {
        const f = path.join(EV, 'T-01.txt');
        if (mtime(f) < since) return { problems: [`${id} evidence/T-01.txt missing or older than required`], clean: false };
        return { problems, clean: /^OK \(/m.test(read(f)) };
    }
    const shot = path.join(DIR, 'screens', `${id}.png`);
    if (mtime(shot) < since) problems.push(`${id} screens/${id}.png missing or older than required`);
    else if (!isPng(shot)) problems.push(`${id} screens/${id}.png is not a PNG`);
    const con = path.join(EV, 'console', `${id}.txt`);
    if (mtime(con) < since) problems.push(`${id} evidence/console/${id}.txt missing or older than required`);
    else if (/^(error|warning)\b/im.test(read(con))) clean = false;
    if (id.startsWith('S-')) {
        const ff = path.join(EV, 'fonts', `${id}.json`);
        if (mtime(ff) < since) problems.push(`${id} evidence/fonts/${id}.json missing or older than required`);
        else {
            let loaded = [];
            try { loaded = JSON.parse(read(ff)).loaded || []; } catch { problems.push(`${id} fonts json unreadable`); }
            const need = ['Plus Jakarta Sans', ...(SERIF.includes(id) ? ['Source Serif 4'] : [])];
            if (!need.every((f) => loaded.includes(f))) clean = false;
        }
    }
    return { problems, clean };
}

function check(mode, ids) {
    const r = rows();
    const start = mtime(path.join(EV, 'walk-start.stamp'));
    if (start < 0) fail(['evidence/walk-start.stamp missing']);
    const since = mode === 'clean' ? Math.max(start, ...OWNERS.map((o) => mtime(stampFile(o)))) : start;
    const bad = [];
    for (const id of ids) {
        const row = r[id];
        if (!row) { bad.push(`${id} row missing`); continue; }
        const ev = evidence(id, since);
        bad.push(...ev.problems);
        if (row.result === 'passed') {
            if (!ev.clean) bad.push(`${id} marked passed but evidence shows console errors, missing fonts or a failing test`);
            if (row.console !== 'none') bad.push(`${id} passed but console column is "${row.console}"`);
        } else if (row.result === 'failed' && mode === 'complete') {
            if (!OWNERS.includes(row.owner)) bad.push(`${id} failed without a valid owner ("${row.owner}")`);
        } else {
            bad.push(`${id} result "${row.result}" not allowed in ${mode} mode`);
        }
    }
    if (bad.length) fail(bad);
    console.log(`${ids.length} rows ${mode}`);
}

function failedIds() { const r = rows(); return ALL.filter((id) => r[id] && r[id].result === 'failed'); }

const [cmd, arg, scope] = process.argv.slice(2);
if (cmd === 'complete' || cmd === 'clean') check(cmd, parseIds(arg));
else if (cmd === 'failed') console.log(failedIds().join('\n'));
else if (cmd === 'fixes' && OWNERS.includes(arg)) {
    const r = rows();
    const start = mtime(path.join(EV, 'walk-start.stamp'));
    const capped = failedIds().filter((id) => r[id].owner === arg).slice(0, CAP);
    const mine = scope === 'runtime' ? capped.filter((id) => !evidence(id, start).clean) : capped;
    const notes = read(path.join(EV, arg === 'Developer' ? 'fixes-developer.md' : 'fixes-uiux.md')) || '';
    const bad = [];
    for (const id of mine) {
        if (!new RegExp(`^\\|?\\s*${id}\\s*\\|`, 'm').test(notes)) bad.push(`${id} has no fix note`);
        if (arg === 'Developer') {
            // Architect decision (Phase 2): a row blocked by another row's bug may cite that root row instead of its own
            // failing-first run ("dependent row, root cause F-06"). The root row must have its own red run, and the row is
            // still re-walked in the browser in 02-09.
            const dep = (notes.match(new RegExp(`^\\|?\\s*${id}\\s*\\|.*?dependent row, root cause (F-\\d+|T-01)`, 'm')) || [])[1];
            const src = dep && dep !== id ? dep : id;
            const red = read(path.join(EV, 'red', `${src}.txt`)) ?? (src === 'T-01' ? read(path.join(EV, 'T-01.txt')) : null);
            if (!red || !/FAILURES!|ERRORS!/.test(red)) bad.push(`${id} has no failing-first run in evidence/red/${src}.txt`);
        }
    }
    if (bad.length) fail(bad);
    if (mine.length) fs.writeFileSync(stampFile(arg), new Date().toISOString() + '\n');
    const over = failedIds().filter((id) => r[id].owner === arg).length - CAP;
    console.log(`${mine.length} ${arg} rows fixed${over > 0 ? `; ${over} rows over the cap of ${CAP}: request a gap-closure plan` : ''}`);
} else {
    fail(['usage: node check-walk.cjs complete|clean [IDS] | failed | fixes <Developer|UI/UX> [runtime]']);
}
