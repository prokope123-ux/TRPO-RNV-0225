import { test } from 'node:test'
import assert from 'node:assert/strict'
import { execFileSync } from 'node:child_process'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
const cwd = fileURLToPath(new URL('../',import.meta.url))
const git = (...args) => execFileSync('git',args,{cwd,encoding:'utf8'})
const paths = git('ls-files','-z','--','.').split('\0').filter(Boolean)
test('Git: нет локальных артефактов и файлов ключей', () => {
  assert.ok(paths.length)
  assert.deepEqual(paths.filter(p => /(^|\/)(node_modules|dist|\.env(?:\..*)?|\.DS_Store)(\/|$)|\.(pem|key|log|tmp)$/i.test(p)),[])
})
test('Git: проверка типовых форматов секретов', () => {
  const patterns = [/-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----/, /\bgh[pousr]_[A-Za-z0-9]{20,}\b/, /\bAKIA[0-9A-Z]{16}\b/]
  const found = []
  for(const p of paths.filter(p=>/\.(js|mjs|vue|json|md|csv|html|css|svg)$/.test(p)&&p!=='tests/hygiene.mjs')) {
    if(patterns.some(r=>r.test(readFileSync(new URL(p,new URL('../',import.meta.url)),'utf8')))) found.push(p)
  }
  assert.deepEqual(found,[])
})
