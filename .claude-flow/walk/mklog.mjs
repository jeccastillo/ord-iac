import fs from 'node:fs'; import path from 'node:path';
const D = 'C:/xampp8/htdocs/ord-portal/.claude/worktrees/agent-ae5171f0b28f745c0/.planning/phases/03-publication';
const R = 'C:/xampp8/htdocs/ord-portal/.claude/worktrees/agent-ae5171f0b28f745c0/.claude-flow/walk/results3';
const ids = ['T-01', ...Array.from({ length: 10 }, (_, i) => 'S-' + String(i + 1).padStart(2, '0')), ...Array.from({ length: 12 }, (_, i) => 'F-' + String(i + 1).padStart(2, '0'))];
const t = fs.readFileSync(D + '/evidence/T-01.txt', 'utf8'); const ok = /^OK/m.test(t);
let out = '# Phase 3 browser log (run r1)\n\nGenerated from real runs by `.claude-flow/walk/walk3.mjs` (headless Chrome over CDP, 127.0.0.1:8000, throwaway SQLite). Columns: id | role | url | mockup | expected | result | console | owner | screenshot\n\n| id | role | url | mockup | expected | result | console | owner | screenshot |\n|---|---|---|---|---|---|---|---|---|\n';
for (const id of ids) {
  if (id === 'T-01') { out += `| T-01 | - | tests/Feature/Security | - | Phase 3 security tests pass | ${ok ? 'passed' : 'failed'} | none | ${ok ? '-' : 'Developer'} | evidence/T-01.txt |\n`; continue; }
  const r = JSON.parse(fs.readFileSync(`${R}/${id}.json`, 'utf8'));
  out += `| ${r.id} | ${r.role} | ${r.url} | ${r.mockup} | ${r.expected} | ${r.result} | ${r.console} | ${r.owner} | ${r.screenshot} |\n`;
}
fs.writeFileSync(D + '/03-BROWSER-LOG.md', out + '\n' + fs.readFileSync(D + '/evidence/log-notes.md', 'utf8'));
