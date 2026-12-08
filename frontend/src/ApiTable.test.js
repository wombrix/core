import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, test, vi } from 'vitest'
import ApiTable from './ApiTable.vue'

afterEach(() => vi.unstubAllGlobals())

test('shows loading, scalar rows and a saved source selection', async () => {
  let finish
  const fetch = vi.fn(() => new Promise((resolve) => { finish = resolve }))
  vi.stubGlobal('fetch', fetch)
  const brix = mount(ApiTable, { props: { editing: true, config: { title: 'Tabelle', source: 'work data' } } })
  expect(brix.get('[role=status]').text()).toContain('geladen')
  expect(fetch.mock.calls[0][0]).toBe('/api/table?source=work+data')
  finish({ ok: true, json: async () => ({ rows: [{ Name: '<b>Text</b>' }, { Count: 2 }] }) })
  await flushPromises()
  expect(brix.findAll('th').map((header) => header.text())).toEqual(['Name', 'Count'])
  expect(brix.get('td').text()).toBe('<b>Text</b>')
  expect(brix.find('td b').exists()).toBe(false)
  await brix.get('form input[required]').setValue('Übersicht')
  await brix.get('form input:not([required])').setValue('other')
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0]).toEqual({ title: 'Übersicht', source: 'other' })
})

test('shows no request without a source, distinguishes empty and failed results and ignores stale requests', async () => {
  let resolveStale
  let rejectStale
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => ({ rows: [] }) })
    .mockImplementationOnce(() => new Promise((resolve) => { resolveStale = resolve }))
    .mockImplementationOnce(() => new Promise((_, reject) => { rejectStale = reject }))
    .mockResolvedValueOnce({ ok: false })
  vi.stubGlobal('fetch', fetch)
  const brix = mount(ApiTable, { props: { config: { title: 'Tabelle', source: '' } } })
  expect(fetch).not.toHaveBeenCalled()
  for (const source of ['empty', 'stale success', 'stale error', 'failure']) {
    await brix.setProps({ config: { title: 'Tabelle', source } })
    await flushPromises()
    if (source === 'empty') {
      expect(brix.text()).toContain('Keine Daten')
    }
  }
  expect(brix.get('[role=alert]').text()).toContain('nicht geladen')
  expect(fetch.mock.calls[1][1].signal.aborted).toBe(true)
  expect(fetch.mock.calls[2][1].signal.aborted).toBe(true)
  resolveStale({ ok: true, json: async () => ({ rows: [{ stale: true }] }) })
  rejectStale(new Error('stale'))
  await flushPromises()
  expect(brix.get('[role=alert]').text()).toContain('nicht geladen')
  expect(brix.find('table').exists()).toBe(false)
})
