import fs from 'node:fs';import path from 'node:path';
const root='C:/xampp8/htdocs/ord-portal/.planning/phases/02-browser-verification-and-polish';const results=new URL('./results/',import.meta.url);const ids=['S-01','S-02','S-03','S-04','S-05','S-06','S-07','S-08','S-09','S-10','S-11',...Array.from({length:8},(_,i)=>'S-'+String(i+12).padStart(2,'0')),...Array.from({length:16},(_,i)=>'F-'+String(i+16).padStart(2,'0')),'F-10','F-12','F-14'];
const overrides={
'S-01':{result:'unverified',owner:'-',note:'News and activities are empty in the seed, so the populated mockup section could not be compared; the proposal deadline card is waived.'},
'S-02':{result:'unverified',owner:'-',note:'Only one published issue exists in the seed; the mockup past-issues section and multiple-year filters could not be compared.'},
'S-03':{result:'unverified',owner:'-',note:'The sample has no author affiliation, article type, accepted date or related articles; those mockup elements could not be verified with this fixture.'},
'S-04':{result:'passed',owner:'-',note:'Architect waiver: DOM focus-order and focus-style audit used; real Tab events unavailable in headless Chrome; user manual keyboard check remains required.'},
'S-06':{result:'passed',owner:'-',note:'Architect waiver: DOM focus-order and focus-style audit used; real Tab events unavailable in headless Chrome; user manual keyboard check remains required.'},
'S-10':{result:'passed',owner:'-',note:'Request extension and Last saved are waived by Architect; original r3 screen audit passed.'},
'S-12':{result:'failed',owner:'UI/UX',note:'Compared with image21: Add user button is absent; combined activity panel and Staff filter are waived.'},
'F-30':{result:'unverified',owner:'-',note:'Pagination and items were exercised, but unread-before badge selector read the label Notifications instead of a number; the visit marked notifications read, so clearing could not be verified from this run.'}
};
const file=path.join(root,'02-BROWSER-LOG.md');let lines=fs.readFileSync(file,'utf8').split(/\r?\n/);const visited=new Set();
lines=lines.map(line=>{const id=(line.split('|')[1]||'').trim();if(!ids.includes(id))return line;const r=JSON.parse(fs.readFileSync(new URL(id+'.json',results),'utf8'));if(r.run!=='r3')throw Error('stale result '+id);const o=overrides[id];if(o){r.result=o.result;r.owner=o.owner;r.expected=r.expected.split(' / Mockup comparison not yet recorded')[0].split(' / Compared with image')[0]+' / '+o.note}visited.add(id);return `| ${id} | ${r.role} | ${r.url} | ${r.mockup} | ${r.expected.replace(/\|/g,'/')} | ${r.result} | ${r.console} | ${r.owner} | ${r.screenshot} |`});
for(const id of ids)if(!visited.has(id))throw Error('Missing log row '+id);fs.writeFileSync(file,lines.join('\n'));console.log(ids.length+' rows updated from r3 evidence');
