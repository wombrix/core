import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, test, vi } from 'vitest'
import Workspace from './Workspace.vue'

afterEach(() => {
  vi.unstubAllGlobals()
  document.body.innerHTML = ''
})

function render(fetch) {
  document.body.innerHTML = '<form action="/logout"><input name="csrf" value="token"></form>'
  vi.stubGlobal('fetch', fetch)
  return mount(Workspace)
}

test('loads a workspace and saves adding, editing, reordering and removing independent collections', async () => {
  const fetch = vi.fn().mockResolvedValueOnce({ ok: true, json: async () => ({ revision: 3, brix: [] }) })
  fetch.mockImplementation(async (_, request) => {
    const { revision, brix } = JSON.parse(request.body)
    return { ok: true, status: 200, json: async () => ({ revision: revision + 1, brix }) }
  })
  const desktop = render(fetch)
  await flushPromises()
  const add = desktop.get('[aria-label="Brix-Katalog"] button')
  await add.trigger('click')
  await flushPromises()
  await add.trigger('click')
  await flushPromises()
  expect(desktop.findAll('article')).toHaveLength(2)
  expect(fetch.mock.calls[1][1].headers['X-CSRF-Token']).toBe('token')

  const first = desktop.findAll('article')[0]
  await first.get('[name=collection-title]').setValue('Arbeit')
  await first.get('form').trigger('submit')
  await flushPromises()
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Arbeit', 'Meine Links'])

  await first.get('select[aria-label="Brix-Größe"]').setValue('2')
  await flushPromises()
  expect(desktop.findAll('article')[0].attributes('style')).toContain('span 2')
  expect(JSON.parse(fetch.mock.calls.at(-1)[1].body).brix[0].width).toBe(2)

  await first.get('select[aria-label="Brix-Höhe"]').setValue('2')
  await flushPromises()
  expect(desktop.findAll('article')[0].element.style.gridRow).toBe('span 2')
  expect(JSON.parse(fetch.mock.calls.at(-1)[1].body).brix[0].height).toBe(2)

  const button = (article, text) => desktop.findAll('article')[article].findAll('button').find((control) => control.text() === text)
  await button(0, 'Nach unten').trigger('click')
  await flushPromises()
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Meine Links', 'Arbeit'])
  await button(1, 'Nach oben').trigger('click')
  await flushPromises()
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Arbeit', 'Meine Links'])
  await button(1, 'Brix entfernen').trigger('click')
  await flushPromises()
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Arbeit'])
})

test('reports loading and saving errors without discarding the loaded workspace', async () => {
  const failed = render(vi.fn().mockResolvedValue({ ok: false }))
  await flushPromises()
  expect(failed.get('[role=alert]').text()).toContain('geladen')
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => ({ revision: 0, brix: [] }) })
    .mockResolvedValueOnce({ ok: false, status: 409 })
    .mockResolvedValueOnce({ ok: false, status: 500 })
  const desktop = render(fetch)
  await flushPromises()
  const add = desktop.get('[aria-label="Brix-Katalog"] button')
  await add.trigger('click')
  await flushPromises()
  expect(desktop.get('[role=alert]').text()).toContain('anderen Fenster')
  await add.trigger('click')
  await flushPromises()
  expect(desktop.get('[role=alert]').text()).toContain('gespeichert')
})

test('the catalog offers all four built-in types and sends the selected stable identifier', async () => {
  const fetch = vi.fn().mockResolvedValueOnce({ ok: true, json: async () => ({ revision: 3, brix: [] }) })
  fetch.mockImplementation(async (_, request) => {
    const { revision, brix } = JSON.parse(request.body)
    return { ok: true, status: 200, json: async () => ({ revision: revision + 1, brix }) }
  })
  const desktop = render(fetch)
  await flushPromises()
  const catalog = desktop.get('[aria-label="Brix-Katalog"]')
  const buttons = catalog.findAll('button')
  expect(buttons.map((button) => button.text())).toEqual([
    'Link-Sammlung hinzufügen',
    'Eingebettete Anwendung hinzufügen',
    'API-Tabelle hinzufügen',
    'Text und Markdown hinzufügen',
  ])
  for (const button of buttons) {
    await button.trigger('click')
    await flushPromises()
  }
  expect(JSON.parse(fetch.mock.calls.at(-1)[1].body).brix.map(({ type, config }) => ({ type, config }))).toEqual([
    { type: 'link-collection', config: { title: 'Meine Links', links: [] } },
    { type: 'embedded-application', config: { title: 'Anwendung', url: '' } },
    { type: 'api-table', config: { title: 'API-Tabelle', source: '' } },
    { type: 'markdown', config: { title: 'Notizen', content: '' } },
  ])
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Meine Links', 'Anwendung', 'API-Tabelle', 'Notizen'])
})
