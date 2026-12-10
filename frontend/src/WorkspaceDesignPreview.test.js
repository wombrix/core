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
  expect(preview.findAll('article')).toHaveLength(5)
  expect(preview.findAll('article .brix-collapsed')).toHaveLength(3)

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
  await preview.get('form[aria-label="Workspace-Farben"]').trigger('submit')
  await flushPromises()
  expect(preview.get('.workspace-surface').element.style.getPropertyValue('--workspace-background')).toBe('#edf2ed')
  await preview.get('[aria-label="Standardfarben wiederherstellen"]').trigger('click')
  await flushPromises()
  expect(background.element.value).toBe('#f5f7fb')
  expect(preview.get('.workspace-surface').element.style.getPropertyValue('--workspace-background')).toBe('#f5f7fb')
  const title = preview.get('[name=workspace-title]')
  await title.setValue('')
  await title.trigger('invalid')
  expect(title.element.validationMessage).toBe('Fülle dieses Feld aus.')
  await title.setValue('Geänderter Titel')
  await preview.get('form[aria-label="Workspace-Titel"]').trigger('submit')
  await flushPromises()
  expect(preview.get('h1').text()).toBe('Geänderter Titel')
  expect(preview.get('#preview-actions button').text()).toBe('Fertig')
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
