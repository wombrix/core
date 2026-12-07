import { readFileSync } from 'node:fs'

const report = JSON.parse(readFileSync(new URL('../frontend/coverage/coverage-summary.json', import.meta.url)))
const { covered, total } = report.total.branches
if (Object.keys(report).length < 2 || !Number.isInteger(covered) || !Number.isInteger(total)) {
  throw new Error('Missing frontend source branch counts')
}
console.log(`Frontend C1: ${covered}/${total} branches${total === 0 ? ' (no measurable branches)' : ''}`)
process.exitCode = covered === total ? 0 : 1
