import { performance } from 'node:perf_hooks'
import { readFileSync } from 'node:fs'
import { filterItems, normalizeItems, makeDataset } from '../src/lib/catalog.js'

const read = name => JSON.parse(readFileSync(new URL('../dataset/' + name, import.meta.url), 'utf8'))
const cases = read('performance_cases.json')
const size = cases.find(x => x.case === 'filter_1000').items
const switches = cases.find(x => x.case === 'rapid_filter_switch').switches
const rows = makeDataset(size, normalizeItems(read('broken_items.json')))
const median = values => values.sort((a,b) => a-b)[Math.floor(values.length/2)]
for (const [name, count] of [['filter_1000', 1], ['rapid_filter_switch', switches]]) {
  const run = repeats => {
    let checksum = 0
    const start = performance.now()
    for (let i=0; i<count; i++) {
      const query = i % 2 ? '#1' : ''
      for (let j=0; j<repeats; j++) {
        const result = filterItems(rows, query, 'all')
        if (j === 0) checksum += result.length
      }
    }
    return { ms: performance.now()-start, checksum }
  }
  for (let i=0;i<5;i++) { run(2); run(1) }
  const before = [], after = []
  for (let i=0;i<21;i++) {
    const a=run(2), b=run(1)
    if(a.checksum!==b.checksum) throw Error('Несовпадение результатов')
    before.push(a.ms); after.push(b.ms)
  }
  console.log(name, { items:size, switches:count, repeatedFilterMs:median(before), singleFilterMs:median(after) })
}
