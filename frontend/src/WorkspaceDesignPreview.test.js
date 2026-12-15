import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, test } from 'vitest'
import Preview from '../preview/Preview.vue'
import { previewRequest } from '../preview/sampleWorkspace.js'
import { applyLanguage } from './i18n.js'

enableAutoUnmount(afterEach)

afterEach(() => {
  history.replaceState(null, '', '/')
  applyLanguage('de')
})

test('switches the design while retaining the workspace and runs a preview-only session', async () => {
  history.replaceState(null, '', '/preview/?variant=b')
  const preview = mount(Preview, { attachTo: document.body })
  await flushPromises()
  expect(preview.attributes('data-variant')).toBe('b')
  expect(preview.get('[role=tab][aria-selected=true]').text()).toBe('Team Neusta')
  expect(preview.get('h1').text()).toBe('Mein persönliches Dashboard')
  expect(preview.findAll('[role=tab]').map(tab => tab.text())).toEqual(['Startseite', 'Zweiter Tab', 'Team Neusta'])
  expect(preview.get('.workspace-grid').element.style.getPropertyValue('--column-count')).toBe('3')
  expect(preview.findAll('article .brix-actions h2').map(title => title.text())).toEqual([
    'Team Neusta lokal', 'Team Neusta CTest', 'Team Neusta PROD', 'Anwendung', 'Anwendung',
  ])
  expect(preview.findAll('article').map(article => article.get('button[aria-expanded]').attributes('aria-expanded')))
    .toEqual(['false', 'false', 'false', 'true', 'true'])
  expect(preview.findAll('article .brix-body [role=status]').map(status => status.text()))
    .toEqual(Array(5).fill('Keine Anwendung eingerichtet.'))

  const collapse = preview.get('article button[aria-expanded]')
  await collapse.trigger('click')
  await preview.get('.comparison-bar button').trigger('click')
  expect(preview.attributes('data-variant')).toBe('a')
  expect(location.search).toBe('?variant=a')
  expect(collapse.attributes('aria-expanded')).toBe('true')

  await preview.get('#preview-actions .icon-button').trigger('click')
  expect(preview.find('[aria-label="API-Tabelle hinzufügen"]').exists()).toBe(false)
  expect(preview.find('[aria-label="Eingebettete Anwendung hinzufügen"]').exists()).toBe(true)
  await preview.get('.settings-tab').trigger('click')
  expect(preview.find('a[download]').exists()).toBe(false)
  const background = preview.get('input[type=color][name=background]')
  expect(background.element.value).toBe('#f5f7fb')
  await background.setValue('#edf2ed')
  await preview.get('form[aria-label="Design & Farben"]').trigger('submit')
  await flushPromises()
  expect(preview.get('.workspace-surface').element.style.getPropertyValue('--workspace-background')).toBe('#edf2ed')
  await preview.get('[aria-label="Standardfarben wiederherstellen"]').trigger('click')
  await preview.get('.appearance').trigger('submit')
  await flushPromises()
  expect(background.element.value).toBe('#f5f7fb')
  expect(preview.get('.workspace-surface').element.style.getPropertyValue('--workspace-background')).toBe('#f5f7fb')
  const title = preview.get('[name=workspace-title]')
  await title.setValue('')
  await title.trigger('invalid')
  expect(title.element.validationMessage).toBe('Fülle dieses Feld aus.')
  await title.setValue('Geänderter Titel')
  await preview.get('form[aria-label="Benutzereinstellungen"]').trigger('submit')
  await flushPromises()
  expect(preview.get('h1').text()).toBe('Geänderter Titel')
  expect(preview.get('#preview-actions button').text()).toBe('Fertig')
  await preview.get('[role=tab]:nth-child(3)').trigger('click')
  const brix = preview.get('article')
  await brix.get('.brix-edit-button').trigger('click')
  await brix.get('input[type=url]').setValue('https://example.test/')
  await brix.get('.brix-editor form').trigger('submit')
  await flushPromises()
  expect(brix.find('iframe').exists()).toBe(false)
  expect(brix.get('.brix-content [role=status]').text()).toContain('Die Instanzrichtlinie sperrt')
  await preview.get('#preview-actions button').trigger('click')
  expect(preview.find('.settings-tab').exists()).toBe(false)

  await preview.get('form[action="/logout"]').trigger('submit')
  expect(preview.get('h1').text()).toBe('Vorschau beendet')
  await preview.get('.preview-ended button').trigger('click')
  await flushPromises()
  expect(preview.get('h1').text()).toBe('Geänderter Titel')
})

test('keeps the sample transport local and records edits only for the current preview', async () => {
  const request = previewRequest()
  const original = await (await request('/api/workspace')).json()
  expect(original.settings).toEqual({ title: 'Mein persönliches Dashboard', locale: 'de' })
  expect(original.tabs[0]).toMatchObject({ id: 'home', brix: [{ type: 'link-collection' }] })
  expect(original.tabs[1]).toMatchObject({ id: 'second', brix: [] })
  const items = original.tabs[2].brix
  expect(items.every(({ id }) => id.length > 0)).toBe(true)
  expect(new Set(items.map(({ id }) => id)).size).toBe(items.length)
  expect(items.every(({ config }) => config.url === '' && config.frameStatus === 'empty')).toBe(true)
  const document = structuredClone(original)
  document.tabs[2].brix[0].config.url = 'https://example.test/'
  document.tabs[2].brix.push({ id: 'notes', type: 'markdown', config: { title: 'Notes', content: '' } })
  const saved = await (await request('/api/workspace', { method: 'PUT', body: JSON.stringify(document) })).json()
  expect(saved.revision).toBe(1)
  expect(saved.tabs[2].brix[0].config.frameStatus).toBe('blocked')
  expect(saved.tabs[2].brix[1].config.frameStatus).toBe('empty')
  expect(saved.tabs[2].brix.at(-1)).toEqual(document.tabs[2].brix.at(-1))
  expect(await (await previewRequest()('/api/workspace')).json()).toEqual(original)
  expect((await request('/api/workspace/frame', { method: 'POST' })).status).toBe(501)
})

test('adds and edits a link collection from the tab toolbar on HTTP LAN', async () => {
  const previous = Object.getOwnPropertyDescriptor(crypto, 'randomUUID')
  Object.defineProperty(crypto, 'randomUUID', { configurable: true, value: undefined })
  try {
    const preview = mount(Preview, { attachTo: document.body })
    await flushPromises()
    await preview.get('#preview-actions .icon-button').trigger('click')
    const toolbar = preview.get('.workspace-tab-tools')
    await toolbar.get('[aria-label="Brix hinzufügen"]').trigger('click')
    await toolbar.get('[aria-label="Link-Sammlung hinzufügen"]').trigger('click')
    await flushPromises()
    const collection = preview.findAll('article').at(-1)
    expect(collection.get('h2').text()).toBe('Meine Links')
    await collection.get('.brix-edit-button').trigger('click')
    await collection.get('[data-add-link]').trigger('click')
    await collection.get('[name=link-title]').setValue('WomBrix')
    await collection.get('[name=link-url]').setValue('https://github.com/wombrix/core')
    await collection.get('.brix-editor form').trigger('submit')
    await flushPromises()
    await preview.get('#preview-actions button').trigger('click')
    expect(collection.get('.brix-content a').attributes('href')).toBe('https://github.com/wombrix/core')
  } finally {
    if (previous) Object.defineProperty(crypto, 'randomUUID', previous)
    else delete crypto.randomUUID
  }
})
