import { readFileSync, readdirSync } from 'node:fs'
import { test } from 'node:test'
import assert from 'node:assert/strict'
const root = new URL('../', import.meta.url)
const projects = ['pr12-options','pr13-composition','pr14-quality','pr15-weather']
const read = (p,f) => readFileSync(new URL(p+'/'+f,root),'utf8')
for (const p of projects) {
  test(p + ': единая точка входа', () => {
    assert.match(read(p,'src/main.js'), /createApp\(App\)\.mount\('#app'\)/)
    assert.match(read(p,'vite.config.js'), /plugins:\s*\[vue\(\)\]/)
  })
  test(p + ': исходные данные сохранены', () => {
    for (const f of readdirSync(new URL(p+'/src/data/',root))) {
      assert.equal(read(p,'src/data/'+f),read(p,'dataset/'+f),f)
    }
  })
  test(p + ': API компонента', () => {
    const app = read(p,'src/App.vue')
    if(p === projects[0]) {
      for(const token of ['data()', 'computed:', 'mounted()', 'methods:']) assert.ok(app.includes(token),token)
    } else assert.match(app, /<script setup>/)
  })
}
for (const p of projects.slice(0,3)) {
  test(p + ': ключ списка', () => assert.match(read(p,'src/components/ItemList.vue'), /:key="item\.id"/))
}
test('ПР14: фильтрация в computed', () => assert.match(read(projects[2],'src/composables/useItems.js'), /computed\(\(\) => filterItems/))
test('ПР15: обработка HTTP и отмена', () => {
  const code = read(projects[3],'src/composables/useWeather.js')
  for(const token of ['response.ok','AbortController','requestId','onBeforeUnmount']) assert.ok(code.includes(token),token)
})
