import { spawnSync } from 'node:child_process'
import { fileURLToPath } from 'node:url'
const root = new URL('../',import.meta.url)
const npm = process.platform === 'win32' ? 'npm.cmd' : 'npm'
const results = []
function run(label, command, args, dir='') {
  const result = spawnSync(command,args,{cwd:fileURLToPath(new URL(dir || './',root)),stdio:'inherit',shell:process.platform==='win32' && command===npm})
  results.push([label,result.status===0])
}
run('Архитектура',process.execPath,['--test','tests/architecture_check.mjs'])
run('Гигиена Git',process.execPath,['--test','tests/hygiene.mjs'])
for(const p of ['pr12-options','pr13-composition','pr14-quality','pr15-weather']) {
  if(process.argv.includes('--install')) run(p+' install',npm,['install'],p+'/')
  run(p+' build',npm,['run','build'],p+'/')
  if(p==='pr14-quality'||p==='pr15-weather') run(p+' test',npm,['run','test'],p+'/')
  if(p==='pr14-quality') run(p+' lint',npm,['run','lint'],p+'/')
}
for(const [label,ok] of results) console.log(ok?'[ OK ]':'[FAIL]',label)
process.exitCode = results.every(x=>x[1]) ? 0 : 1
