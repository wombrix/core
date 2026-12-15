import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, test, vi } from 'vitest'
import { h } from 'vue'
import App from './App.vue'
import Workspace from './Workspace.vue'

enableAutoUnmount(afterEach)

afterEach(() => {
  vi.unstubAllGlobals()
  document.body.innerHTML = ''
})

function render(fetch, { component = Workspace, slots } = {}) {
  document.body.innerHTML = '<form action="/logout"><input name="csrf" value="token"></form>'
  vi.stubGlobal('fetch', fetch)
  return mount(component, { attachTo: document.body, slots })
}

function documentWith(brix, revision = 0) {
  return { revision, tabs: [{ id: 'workspace', title: 'Workspace', brix }] }
}

function button(wrapper, label) {
  return wrapper.findAll('button').find((control) => (control.attributes('aria-label') ?? control.text()) === label)
}

async function startEditing(desktop) {
  const control = button(desktop, 'Workspace bearbeiten')
  expect(desktop.get('.workspace-surface').element.disabled).toBe(false)
  expect(desktop.find('[role=alert]').exists()).toBe(false)
  await control.trigger('click')
}

test('loads a workspace and saves adding, editing, reordering and removing independent collections', async () => {
  const fetch = vi.fn().mockResolvedValueOnce({ ok: true, json: async () => (documentWith([], 3)) })
  fetch.mockImplementation(async (_, request) => {
    const { revision, tabs } = JSON.parse(request.body)
    return { ok: true, status: 200, json: async () => ({ revision: revision + 1, tabs }) }
  })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  const add = desktop.get('[aria-label="Brix-Katalog"] button')
  await add.trigger('click')
  await flushPromises()
  await add.trigger('click')
  await flushPromises()
  expect(desktop.findAll('article')).toHaveLength(2)
  expect(fetch.mock.calls[0]).toEqual(['/api/workspace'])
  expect(fetch.mock.calls[1]).toEqual(['/api/workspace', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': 'token' },
    body: expect.any(String),
  }])

  const first = desktop.findAll('article')[0]
  const edit = button(first, 'Brix bearbeiten')
  await edit.trigger('click')
  await flushPromises()
  expect(document.activeElement).toBe(first.get('[name=collection-title]').element)
  expect(edit.attributes('aria-expanded')).toBe('true')
  await first.get('[name=collection-title]').setValue('Arbeit')
  await first.get('form').trigger('submit')
  await flushPromises()
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Arbeit', 'Meine Links'])
  expect(document.activeElement).toBe(edit.element)
  expect(edit.attributes('aria-expanded')).toBe('false')

  const tileSettings = first.get('details')
  expect(tileSettings.get('summary').text()).toBe('Brix-Einstellungen')
  await tileSettings.get('input[name="width"]').setValue('2')
  await tileSettings.get('form[aria-label="Brix-Breite"]').trigger('submit')
  await flushPromises()
  expect(desktop.findAll('article')[0].attributes('style')).toContain('span 2')
  expect(JSON.parse(fetch.mock.calls.at(-1)[1].body).tabs[0].brix[0].width).toBe(2)

  await tileSettings.get('select[aria-label="Brix-Höhe"]').setValue('2')
  await flushPromises()
  expect(desktop.findAll('article')[0].element.style.gridRow).toBe('span 1')
  expect(desktop.findAll('article')[0].classes()).toContain('brix-tall')
  expect(JSON.parse(fetch.mock.calls.at(-1)[1].body).tabs[0].brix[0].height).toBe(2)

  await button(desktop.findAll('article')[0], 'Brix nach unten verschieben').trigger('click')
  await flushPromises()
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Meine Links', 'Arbeit'])
  await button(desktop.findAll('article')[1], 'Brix nach oben verschieben').trigger('click')
  await flushPromises()
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Arbeit', 'Meine Links'])
  await button(first, 'Brix bearbeiten').trigger('click')
  await first.get('[name=collection-title]').setValue('Entwurf')
  const confirm = vi.fn().mockReturnValue(false)
  vi.stubGlobal('confirm', confirm)
  const removed = desktop.findAll('article')[1]
  await button(removed, 'Brix maximieren').trigger('click')
  await button(removed, 'Brix entfernen').trigger('click')
  await flushPromises()
  expect(confirm).not.toHaveBeenCalled()
  expect(desktop.get('.workspace-actions').attributes('inert')).toBeUndefined()
  expect(first.get('[name=collection-title]').element.value).toBe('Entwurf')
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Arbeit'])
})

test('reports loading and saving errors without discarding the loaded workspace', async () => {
  const failed = render(vi.fn().mockResolvedValue({
    ok: false, json: async () => (documentWith([], 1)),
  }))
  await flushPromises()
  expect(failed.get('[role=alert]').text()).toContain('geladen')
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => (documentWith([], 0)) })
    .mockResolvedValueOnce({ ok: false, status: 409 })
    .mockResolvedValueOnce({ ok: false, status: 500, json: async () => (documentWith([], 1)) })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  const add = desktop.get('[aria-label="Brix-Katalog"] button')
  await add.trigger('click')
  await flushPromises()
  expect(desktop.get('[role=alert]').text()).toContain('anderen Fenster')
  await add.trigger('click')
  await flushPromises()
  expect(desktop.get('[role=alert]').text()).toContain('gespeichert')
})

test('the catalog offers all four built-in types and sends the selected stable identifier', async () => {
  const fetch = vi.fn().mockResolvedValueOnce({ ok: true, json: async () => (documentWith([], 3)) })
  fetch.mockImplementation(async (_, request) => {
    const { revision, tabs } = JSON.parse(request.body)
    return { ok: true, status: 200, json: async () => ({ revision: revision + 1, tabs }) }
  })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  const catalog = desktop.get('[aria-label="Brix-Katalog"]')
  const buttons = catalog.findAll('button')
  expect(buttons.map((button) => button.attributes('aria-label'))).toEqual([
    'Link-Sammlung hinzufügen',
    'Eingebettete Anwendung hinzufügen',
    'API-Tabelle hinzufügen',
    'Text und Markdown hinzufügen',
  ])
  for (const button of buttons) {
    await button.trigger('click')
    await flushPromises()
  }
  expect(JSON.parse(fetch.mock.calls.at(-1)[1].body).tabs[0].brix.map(({ type, config }) => ({ type, config }))).toEqual([
    { type: 'link-collection', config: { title: 'Meine Links', links: [] } },
    { type: 'embedded-application', config: { title: 'Anwendung', url: '' } },
    { type: 'api-table', config: { title: 'API-Tabelle', source: '' } },
    { type: 'markdown', config: { title: 'Notizen', content: '' } },
  ])
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Meine Links', 'Anwendung', 'API-Tabelle', 'Notizen'])
})

test('opens a populated workspace in view mode and preserves content and layout when reopened', async () => {
  let stored = documentWith([{
    id: 'existing', type: 'link-collection', width: 2, height: 2,
    config: { title: 'Arbeit', links: [{ title: 'Projekt', url: 'https://example.org/', icon: '' }] },
  }], 1)
  const fetch = vi.fn(async (_, request) => {
    if (request) {
      const { revision, tabs } = JSON.parse(request.body)
      stored = { revision: revision + 1, tabs }
    }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  const desktop = render(fetch)
  await flushPromises()
  const link = desktop.get('article a')
  expect(link.attributes('href')).toBe('https://example.org/')
  expect(link.attributes('target')).toBe('_blank')
  expect(desktop.get('.workspace-actions').findAll('button').map((control) => control.attributes('aria-label'))).toEqual(['Workspace bearbeiten'])
  expect(desktop.find('article form, article select, summary').exists()).toBe(false)
  const article = desktop.get('article')
  expect(article.element.style.gridColumn).toBe('span 2')
  expect(article.element.style.gridRow).toBe('span 1')
  expect(article.classes()).toContain('brix-tall')
  await startEditing(desktop)
  expect(desktop.get('article a').element).toBe(link.element)
  expect(desktop.find('article form:not([aria-label="Brix-Breite"], [aria-label="Brix-Rasterhöhe"])').exists()).toBe(false)
  const catalog = button(desktop, 'Brix hinzufügen')
  expect(catalog.attributes('aria-expanded')).toBe('false')
  await catalog.trigger('click')
  expect(catalog.attributes('aria-expanded')).toBe('true')
  await button(desktop, 'Text und Markdown hinzufügen').trigger('click')
  await flushPromises()
  await article.get('input[name="width"]').setValue('1')
  await article.get('form[aria-label="Brix-Breite"]').trigger('submit')
  await flushPromises()
  await button(desktop, 'Fertig').trigger('click')
  expect(desktop.get('.workspace-actions').findAll('button').map((control) => control.attributes('aria-label'))).toEqual(['Workspace bearbeiten'])
  desktop.unmount()
  const reopened = render(fetch)
  await flushPromises()
  expect(reopened.findAll('h2').map((heading) => heading.text())).toEqual(['Arbeit', 'Notizen'])
  expect(reopened.get('article').element.style.gridColumn).toBe('span 1')
  expect(reopened.find('article form, article select, summary').exists()).toBe(false)
})

test('keeps invalid drafts and asks before leaving, switching or removing the active Brix', async () => {
  const confirm = vi.fn()
  vi.stubGlobal('confirm', confirm)
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => documentWith([
      { id: 'notes', type: 'markdown', config: { title: 'Notizen', content: 'Alt' } },
      { id: 'links', type: 'link-collection', config: { title: 'Links', links: [] } },
    ], 1) })
    .mockResolvedValueOnce({ ok: false, status: 422, json: async () => ({ error: 'invalid_workspace' }) })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  const [notes, links] = desktop.findAll('article')
  await button(notes, 'Brix bearbeiten').trigger('click')
  await button(notes, 'Markdown-Quelltext').trigger('click')
  await notes.get('textarea').setValue('Entwurf')
  await notes.get('form').trigger('submit')
  await flushPromises()
  expect(desktop.get('[role=alert]').text()).toContain('Eingaben')
  expect(notes.get('textarea').element.value).toBe('Entwurf')
  confirm.mockReturnValue(false)
  await button(desktop, 'Fertig').trigger('click')
  await button(links, 'Brix bearbeiten').trigger('click')
  await button(notes, 'Brix entfernen').trigger('click')
  expect(confirm).toHaveBeenCalledTimes(3)
  expect(confirm).toHaveBeenCalledWith('Ungespeicherte Eingaben verwerfen?')
  expect(fetch).toHaveBeenCalledTimes(2)
  expect(desktop.findAll('article form:not([aria-label="Brix-Breite"], [aria-label="Brix-Rasterhöhe"])')).toHaveLength(1)
  expect(notes.get('textarea').element.value).toBe('Entwurf')
  confirm.mockReturnValue(true)
  await button(links, 'Brix bearbeiten').trigger('click')
  expect(desktop.findAll('article form:not([aria-label="Brix-Breite"], [aria-label="Brix-Rasterhöhe"])')).toHaveLength(1)
  expect(links.find('form').exists()).toBe(true)
  expect(desktop.find('[role=alert]').exists()).toBe(false)
  await button(notes, 'Brix bearbeiten').trigger('click')
  await button(notes, 'Markdown-Quelltext').trigger('click')
  expect(notes.get('textarea').element.value).toBe('Alt')
  await notes.get('textarea').setValue('Verwerfen')
  await button(desktop, 'Fertig').trigger('click')
  expect(confirm).toHaveBeenCalledTimes(5)
  expect(desktop.find('article form:not([aria-label="Brix-Breite"], [aria-label="Brix-Rasterhöhe"])').exists()).toBe(false)
  expect(notes.text()).toContain('Alt')
})

test('keeps the active draft on layout changes and a failed removal, then clears it after removal', async () => {
  const confirm = vi.fn().mockReturnValue(true)
  vi.stubGlobal('confirm', confirm)
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => documentWith([
      { id: 'notes', type: 'markdown', config: { title: 'Notizen', content: 'Alt' } },
      { id: 'links', type: 'link-collection', config: { title: 'Links', links: [] } },
    ], 1) })
    .mockImplementationOnce(async (_, request) => ({
      ok: true, json: async () => ({ revision: 2, tabs: JSON.parse(request.body).tabs }),
    }))
    .mockResolvedValueOnce({ ok: false, status: 500 })
    .mockImplementationOnce(async (_, request) => ({
      ok: true, json: async () => ({ revision: 3, tabs: JSON.parse(request.body).tabs }),
    }))
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  const [notes] = desktop.findAll('article')
  await button(notes, 'Brix bearbeiten').trigger('click')
  await button(notes, 'Markdown-Quelltext').trigger('click')
  await notes.get('textarea').setValue('Entwurf')
  await notes.get('input[name="width"]').setValue('2')
  await notes.get('form[aria-label="Brix-Breite"]').trigger('submit')
  await flushPromises()
  expect(notes.get('textarea').element.value).toBe('Entwurf')
  expect(JSON.parse(fetch.mock.calls[1][1].body).tabs[0].brix[0].config.content).toBe('Alt')
  await button(notes, 'Brix entfernen').trigger('click')
  await flushPromises()
  expect(confirm).toHaveBeenCalledTimes(1)
  expect(notes.get('textarea').element.value).toBe('Entwurf')
  await button(notes, 'Brix entfernen').trigger('click')
  await flushPromises()
  expect(desktop.findAll('h2').map((heading) => heading.text())).toEqual(['Links'])
  const links = desktop.get('article')
  await button(links, 'Brix bearbeiten').trigger('click')
  await links.get('[name=collection-title]').setValue('Entwurf')
  await links.get('[name=collection-title]').setValue('Links')
  await button(desktop, 'Fertig').trigger('click')
  expect(confirm).toHaveBeenCalledTimes(2)
  expect(desktop.find('article form:not([aria-label="Brix-Breite"], [aria-label="Brix-Rasterhöhe"])').exists()).toBe(false)
})

test('disables write controls while a workspace save is pending and enables them afterward', async () => {
  let complete
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => (documentWith([], 0)) })
    .mockImplementationOnce(() => new Promise((resolve) => { complete = resolve }))
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  await button(desktop, 'Text und Markdown hinzufügen').trigger('click')
  expect(desktop.get('fieldset').element.disabled).toBe(true)
  complete({ ok: true, json: async () => (documentWith([], 1)) })
  await flushPromises()
  expect(desktop.get('fieldset').element.disabled).toBe(false)
  expect(button(desktop, 'Fertig')).toBeDefined()
})

test('creates, renames, reorders and reopens content tabs', async () => {
  let stored = documentWith([], 5)
  const fetch = vi.fn(async (_, request) => {
    if (request) {
      const { revision, tabs } = JSON.parse(request.body)
      stored = { revision: revision + 1, tabs }
    }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  const desktop = render(fetch)
  await flushPromises()
  expect(desktop.get('[role=tab]').text()).toBe('Workspace')
  await startEditing(desktop)
  expect(button(desktop, 'Tab entfernen').element.disabled).toBe(true)
  await button(desktop, 'Tab hinzufügen').trigger('click')
  await desktop.get('[name=tab-title]').setValue('   ')
  await desktop.get('form[aria-label="Tab hinzufügen"]').trigger('submit')
  expect(fetch).toHaveBeenCalledTimes(1)
  await desktop.get('[name=tab-title]').setValue('  Arbeit  ')
  await desktop.get('form[aria-label="Tab hinzufügen"]').trigger('submit')
  await flushPromises()
  expect(desktop.findAll('[role=tab]').map((tab) => tab.attributes('aria-label') ?? tab.text())).toEqual(['Workspace', 'Arbeit', 'Workspace-Einstellungen'])
  expect(desktop.get('[aria-selected=true]').text()).toBe('Arbeit')
  expect(document.activeElement).toBe(desktop.get('[aria-selected=true]').element)

  await button(desktop, 'Tab umbenennen').trigger('click')
  expect(desktop.get('[name=tab-title]').element.value).toBe('Arbeit')
  await desktop.get('[name=tab-title]').setValue('Planung')
  await desktop.get('form[aria-label="Tab umbenennen"]').trigger('submit')
  await flushPromises()
  await button(desktop, 'Tab nach links verschieben').trigger('click')
  await flushPromises()
  expect(desktop.findAll('[role=tab]').map((tab) => tab.attributes('aria-label') ?? tab.text())).toEqual(['Planung', 'Workspace', 'Workspace-Einstellungen'])
  expect(button(desktop, 'Tab nach links verschieben').element.disabled).toBe(true)
  await button(desktop, 'Tab nach rechts verschieben').trigger('click')
  await flushPromises()
  expect(button(desktop, 'Tab nach rechts verschieben').element.disabled).toBe(true)
  expect(desktop.findAll('[role=tab]').map((tab) => tab.attributes('aria-label') ?? tab.text())).toEqual(['Workspace', 'Planung', 'Workspace-Einstellungen'])
  await button(desktop, 'Tab nach links verschieben').trigger('click')
  await flushPromises()

  desktop.unmount()
  const reopened = render(fetch)
  await flushPromises()
  expect(reopened.findAll('[role=tab]').map((tab) => tab.attributes('aria-label') ?? tab.text())).toEqual(['Planung', 'Workspace'])
  expect(reopened.get('[aria-selected=true]').text()).toBe('Planung')
  expect(button(reopened, 'Tab hinzufügen')).toBeUndefined()
})

test('navigates tabs with roving focus and keeps a Brix draft when switching is cancelled', async () => {
  const tabs = [
    { id: 'one', title: 'Erster', brix: [{ id: 'notes', type: 'markdown', config: { title: 'Notizen', content: 'Alt' } }] },
    { id: 'two', title: 'Zweiter', brix: [] },
    { id: 'three', title: 'Dritter', brix: [] },
  ]
  const confirm = vi.fn().mockReturnValueOnce(false).mockReturnValueOnce(true)
  vi.stubGlobal('confirm', confirm)
  const desktop = render(vi.fn().mockResolvedValue({ ok: true, json: async () => ({ revision: 1, tabs }) }))
  await flushPromises()
  const [first, second, third] = desktop.findAll('[role=tab]')
  expect(first.attributes('tabindex')).toBe('0')
  expect(second.attributes('tabindex')).toBe('-1')
  expect(desktop.get('#' + first.attributes('aria-controls')).attributes('aria-labelledby')).toBe(first.attributes('id'))
  expect(desktop.get('#' + second.attributes('aria-controls')).attributes('hidden')).toBeDefined()
  await first.trigger('keydown', { key: 'ArrowLeft' })
  expect(document.activeElement).toBe(third.element)
  expect(third.attributes('aria-selected')).toBe('true')
  await third.trigger('keydown', { key: 'ArrowRight' })
  expect(document.activeElement).toBe(first.element)
  await first.trigger('keydown', { key: 'ArrowRight' })
  expect(document.activeElement).toBe(second.element)
  await second.trigger('keydown', { key: 'ArrowLeft' })
  expect(document.activeElement).toBe(first.element)

  await startEditing(desktop)
  await button(desktop, 'Brix bearbeiten').trigger('click')
  await button(desktop, 'Markdown-Quelltext').trigger('click')
  await desktop.get('article textarea').setValue('Entwurf')
  await first.trigger('click')
  expect(confirm).not.toHaveBeenCalled()
  await first.trigger('keydown', { key: 'ArrowRight' })
  expect(first.attributes('aria-selected')).toBe('true')
  expect(desktop.get('article textarea').element.value).toBe('Entwurf')
  await first.trigger('keydown', { key: 'ArrowLeft' })
  await flushPromises()
  const settings = button(desktop, 'Workspace-Einstellungen')
  expect(document.activeElement).toBe(settings.element)
  await settings.trigger('keydown', { key: 'ArrowLeft' })
  expect(document.activeElement).toBe(third.element)
  expect(third.attributes('aria-selected')).toBe('true')
  expect(desktop.find('article').exists()).toBe(false)
  await third.trigger('keydown', { key: 'ArrowRight' })
  expect(document.activeElement).toBe(settings.element)
  await settings.trigger('keydown', { key: 'ArrowRight' })
  expect(document.activeElement).toBe(first.element)
  expect(desktop.find('article form:not([aria-label="Brix-Breite"], [aria-label="Brix-Rasterhöhe"])').exists()).toBe(false)
  await first.trigger('keydown', { key: 'End' })
  await flushPromises()
  expect(document.activeElement).toBe(settings.element)
  await settings.trigger('keydown', { key: 'Home' })
  await flushPromises()
  expect(document.activeElement).toBe(first.element)
  await first.trigger('keydown', { key: 'Tab' })
  expect(first.attributes('aria-selected')).toBe('true')
  await second.trigger('click')
  await flushPromises()
  expect(second.attributes('aria-selected')).toBe('true')
})

test('adds to the active tab and preserves Brix order and dimensions when moving or removing a tab', async () => {
  const links = { id: 'links', type: 'link-collection', width: 2, height: 2, config: { title: 'Links', links: [] } }
  const apps = { id: 'app', type: 'embedded-application', config: { title: 'Anwendung', url: '' } }
  let stored = { revision: 1, tabs: [
    { id: 'first', title: 'Erster', brix: [links] },
    { id: 'second', title: 'Zweiter', brix: [apps] },
    { id: 'empty', title: 'Leerer Tab', brix: [] },
  ] }
  const fetch = vi.fn(async (_, request) => {
    if (request) {
      const { revision, tabs } = JSON.parse(request.body)
      stored = { revision: revision + 1, tabs }
    }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  await button(desktop, 'Zweiter').trigger('click')
  await button(desktop, 'Text und Markdown hinzufügen').trigger('click')
  await flushPromises()
  expect(stored.tabs[0].brix).toEqual([links])
  expect(stored.tabs[1].brix.map((item) => item.config.title)).toEqual(['Anwendung', 'Notizen'])

  await button(desktop, 'Erster').trigger('click')
  await desktop.get('[aria-label="Brix in Tab verschieben"]').setValue('second')
  await flushPromises()
  expect(stored.tabs[1].brix[2]).toEqual(links)
  expect(desktop.find('article').exists()).toBe(false)
  await button(desktop, 'Tab entfernen').trigger('click')
  await flushPromises()
  expect(stored.tabs.map((tab) => tab.title)).toEqual(['Zweiter', 'Leerer Tab'])
  expect(desktop.get('[aria-selected=true]').text()).toBe('Zweiter')

  await button(desktop, 'Tab entfernen').trigger('click')
  expect(desktop.get('[aria-selected=true]').text()).toBe('Zweiter')
  expect(desktop.get('form[aria-label="Brix übernehmen"] button[type=submit]').element.disabled).toBe(true)
  await button(desktop, 'Abbrechen').trigger('click')
  expect(desktop.find('form[aria-label="Brix übernehmen"]').exists()).toBe(false)
  await button(desktop, 'Tab entfernen').trigger('click')
  await desktop.get('[name=target-tab]').setValue('empty')
  await desktop.get('form[aria-label="Brix übernehmen"]').trigger('submit')
  await flushPromises()
  expect(stored.tabs[0].brix.map((item) => item.config.title)).toEqual(['Anwendung', 'Notizen', 'Links'])
  expect(stored.tabs[0].brix[2]).toEqual(links)
  expect(desktop.get('[aria-selected=true]').text()).toBe('Leerer Tab')
  expect(desktop.find('[aria-label="Brix in Tab verschieben"]').exists()).toBe(false)
  expect(button(desktop, 'Tab entfernen').element.disabled).toBe(true)
})

test('keeps unsaved Brix edits until a requested move or tab removal succeeds', async () => {
  const notes = { id: 'notes', type: 'markdown', config: { title: 'Notizen', content: 'Alt' } }
  const tabs = [
    { id: 'one', title: 'Erster', brix: [notes] },
    { id: 'two', title: 'Zweiter', brix: [] },
  ]
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => ({ revision: 1, tabs }) })
    .mockResolvedValueOnce({ ok: false, status: 409 })
    .mockImplementation(async (_, request) => ({ ok: true, json: async () => JSON.parse(request.body) }))
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  await button(desktop, 'Brix bearbeiten').trigger('click')
  await button(desktop, 'Markdown-Quelltext').trigger('click')
  await desktop.get('article textarea').setValue('Entwurf')
  const confirm = vi.fn().mockReturnValue(false)
  vi.stubGlobal('confirm', confirm)

  await button(desktop, 'Tab hinzufügen').trigger('click')
  await desktop.get('[name=tab-title]').setValue('Neu')
  await desktop.get('form[aria-label="Tab hinzufügen"]').trigger('submit')
  expect(fetch).toHaveBeenCalledTimes(1)
  await button(desktop, 'Abbrechen').trigger('click')

  await button(desktop, 'Tab entfernen').trigger('click')
  const removal = desktop.get('form[aria-label="Brix übernehmen"]')
  await removal.trigger('submit')
  expect(confirm).toHaveBeenCalledTimes(1)
  await desktop.get('[name=target-tab]').setValue('two')
  await removal.trigger('submit')
  expect(fetch).toHaveBeenCalledTimes(1)
  expect(confirm).toHaveBeenCalledTimes(2)
  await button(desktop, 'Abbrechen').trigger('click')

  const move = desktop.get('[aria-label="Brix in Tab verschieben"]')
  await move.setValue('two')
  expect(fetch).toHaveBeenCalledTimes(1)
  expect(desktop.get('article textarea').element.value).toBe('Entwurf')
  confirm.mockReturnValue(true)
  await move.setValue('two')
  await flushPromises()
  expect(desktop.get('[role=alert]').text()).toContain('anderen Fenster')
  expect(desktop.get('article textarea').element.value).toBe('Entwurf')
  expect(move.element.value).toBe('')
  await button(desktop, 'Brix maximieren').trigger('click')
  await move.setValue('two')
  await flushPromises()
  expect(desktop.find('article').exists()).toBe(false)
  await button(desktop, 'Zweiter').trigger('click')
  expect(desktop.find('article form:not([aria-label="Brix-Breite"], [aria-label="Brix-Rasterhöhe"])').exists()).toBe(false)
  expect(desktop.get('article').text()).toContain('Alt')
})

test('keeps tab management forms open with the entered values when saving fails', async () => {
  const first = { id: 'one', title: 'Erster', brix: [] }
  const second = { id: 'two', title: 'Zweiter', brix: [
    { id: 'notes', type: 'markdown', config: { title: 'Notizen', content: 'Alt' } },
  ] }
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => ({ revision: 1, tabs: [first, second] }) })
    .mockResolvedValue({ ok: false, status: 422, json: async () => ({ error: 'invalid_workspace' }) })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  for (const [action, title] of [['Tab hinzufügen', 'Neu'], ['Tab umbenennen', 'Umbenannt']]) {
    await button(desktop, action).trigger('click')
    const name = desktop.get('[name=tab-title]')
    expect(document.activeElement).toBe(name.element)
    await name.setValue(title)
    await desktop.get(`form[aria-label="${action}"]`).trigger('submit')
    await flushPromises()
    expect(name.element.value).toBe(title)
    expect(desktop.get('[role=alert]').text()).toContain('Eingaben')
    expect(desktop.findAll('[role=tab]').map((tab) => tab.attributes('aria-label') ?? tab.text())).toEqual(['Erster', 'Zweiter', 'Workspace-Einstellungen'])
    await button(desktop, 'Abbrechen').trigger('click')
    expect(document.activeElement).toBe(desktop.get('[aria-selected=true]').element)
  }

  await button(desktop, 'Zweiter').trigger('click')
  await button(desktop, 'Tab entfernen').trigger('click')
  const destination = desktop.get('[name=target-tab]')
  await destination.setValue('one')
  await desktop.get('form[aria-label="Brix übernehmen"]').trigger('submit')
  await flushPromises()
  expect(destination.element.value).toBe('one')
  expect(desktop.get('[aria-selected=true]').text()).toBe('Zweiter')
  expect(desktop.get('article').text()).toContain('Alt')
})

test('shows settings as an edit-only system tab and saves the heading without modifying content tabs', async () => {
  const tabs = [{ id: 'existing', title: 'Erster', brix: [] }]
  let stored = { revision: 1, tabs }
  const fetch = vi.fn(async (_, request) => {
    if (request) {
      const { revision, ...document } = JSON.parse(request.body)
      stored = { revision: revision + 1, ...document }
    }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  const desktop = render(fetch)
  await flushPromises()
  expect(desktop.get('h1').text()).toBe('WomBrix')
  expect(button(desktop, 'Workspace-Einstellungen')).toBeUndefined()
  await startEditing(desktop)
  const settings = button(desktop, 'Workspace-Einstellungen')
  expect(settings.attributes('role')).toBe('tab')
  await desktop.get('[aria-selected=true]').trigger('keydown', { key: 'End' })
  expect(document.activeElement).toBe(settings.element)
  expect(settings.attributes('aria-selected')).toBe('true')
  expect(button(desktop, 'Tab umbenennen')).toBeUndefined()
  expect(button(desktop, 'Tab entfernen')).toBeUndefined()
  expect(desktop.find('[aria-label="Brix-Katalog"]').exists()).toBe(false)
  expect(desktop.find('input[name=columns]').exists()).toBe(false)

  const title = desktop.get('[name=workspace-title]')
  expect(title.element.value).toBe('WomBrix')
  await title.setValue('   ')
  await desktop.get('form[aria-label="Benutzereinstellungen"]').trigger('submit')
  expect(fetch).toHaveBeenCalledTimes(1)
  await title.setValue('  Projekte  ')
  await desktop.get('form[aria-label="Benutzereinstellungen"]').trigger('submit')
  await flushPromises()
  expect(desktop.get('h1').text()).toBe('Projekte')
  expect(title.element.value).toBe('Projekte')
  expect(stored).toEqual({ revision: 2, tabs, settings: { title: 'Projekte' } })

  await button(desktop, 'Fertig').trigger('click')
  expect(desktop.get('[aria-selected=true]').text()).toBe('Erster')
  expect(button(desktop, 'Workspace-Einstellungen')).toBeUndefined()

  await startEditing(desktop)
  await desktop.get('input[name=columns]').setValue('3')
  await desktop.get('form[aria-label="Tab-Raster"]').trigger('submit')
  await flushPromises()
  expect(stored.tabs[0].columns).toBe(3)
  expect(stored.settings).toEqual({ title: 'Projekte' })
  desktop.unmount()
  const reopened = render(fetch)
  await flushPromises()
  expect(reopened.get('h1').text()).toBe('Projekte')
})

test('merges appearance patches and preserves an unsaved title draft on failure or cancelled navigation', async () => {
  const tabs = [{ id: 'existing', title: 'Erster', brix: [] }]
  let stored = { revision: 1, tabs, settings: { title: 'Alt', theme: { background: '#ffffff' } } }
  let reject = true
  const fetch = vi.fn(async (_, request) => {
    if (request) {
      if (reject) return { ok: false, status: 422, json: async () => ({ error: 'invalid_workspace' }) }
      const { revision, ...document } = JSON.parse(request.body)
      stored = { revision: revision + 1, ...document }
    }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  const desktop = render(fetch, {
    component: App,
    slots: {
      'appearance-settings': ({ settings, saveSettings, busy }) => h('button', {
        type: 'button',
        disabled: busy,
        onClick: () => saveSettings({ theme: { background: '#112233' } }),
      }, 'Theme: ' + settings.theme.background),
    },
  })
  const confirm = vi.fn().mockReturnValueOnce(false).mockReturnValueOnce(true)
  vi.stubGlobal('confirm', confirm)
  await flushPromises()
  await startEditing(desktop)
  await button(desktop, 'Workspace-Einstellungen').trigger('click')
  await button(desktop, 'Workspace-Einstellungen').trigger('click')
  const title = desktop.get('[name=workspace-title]')
  await title.setValue('Entwurf')
  await desktop.get('form[aria-label="Benutzereinstellungen"]').trigger('submit')
  await flushPromises()
  expect(desktop.get('h1').text()).toBe('Alt')
  expect(desktop.get('[role=alert]').text()).toContain('Eingaben')
  expect(title.element.value).toBe('Entwurf')

  reject = false
  await button(desktop, 'Theme: #ffffff').trigger('click')
  await flushPromises()
  expect(button(desktop, 'Theme: #112233')).toBeDefined()
  expect(stored.settings).toEqual({ title: 'Alt', theme: { background: '#112233' } })
  expect(title.element.value).toBe('Entwurf')
  await button(desktop, 'Erster').trigger('click')
  expect(confirm).toHaveBeenCalledTimes(1)
  expect(title.element.value).toBe('Entwurf')
  await button(desktop, 'Erster').trigger('click')
  expect(confirm).toHaveBeenCalledTimes(2)
  expect(desktop.get('[aria-selected=true]').text()).toBe('Erster')
  await button(desktop, 'Workspace-Einstellungen').trigger('click')
  await desktop.get('[name=workspace-title]').setValue('Neuer Titel')
  await desktop.get('form[aria-label="Benutzereinstellungen"]').trigger('submit')
  await flushPromises()
  expect(stored.settings).toEqual({ title: 'Neuer Titel', theme: { background: '#112233' } })
})

test('labels the icon actions and keeps edit actions in the correct toolbar', async () => {
  const desktop = render(vi.fn().mockResolvedValue({
    ok: true, json: async () => documentWith([
      { id: 'notes', type: 'markdown', config: { title: 'Notizen', content: '' } },
    ], 1),
  }))
  await flushPromises()
  function checkIcon(scope, label) {
    const control = button(scope, label)
    expect(control.attributes('aria-label')).toBe(label)
    expect(control.attributes('data-tooltip')).toBe(label)
    expect(control.classes()).toContain('icon-button')
    expect(control.get('svg').attributes('aria-hidden')).toBe('true')
    expect(control.text()).toBe('')
  }
  checkIcon(desktop.get('.workspace-actions'), 'Workspace bearbeiten')
  expect(button(desktop.get('article'), 'Brix bearbeiten')).toBeUndefined()
  await startEditing(desktop)
  checkIcon(desktop.get('.workspace-actions'), 'Fertig')
  for (const label of ['Brix bearbeiten', 'Brix nach oben verschieben', 'Brix nach unten verschieben', 'Brix entfernen']) {
    checkIcon(desktop.get('article'), label)
  }
})

test('maximizes, restores, and collapses a Brix without moving or replacing its iframe', async () => {
  const desktop = render(vi.fn().mockResolvedValue({
    ok: true, json: async () => documentWith([
      { id: 'embedded', type: 'embedded-application', width: 2, height: 2,
        config: { title: 'Handball', url: 'https://handball.example/', frameStatus: 'allowed', origin: 'https://handball.example', frameUrl: '/api/frame?id=embedded' } },
      { id: 'notes', type: 'markdown', config: { title: 'Notizen', content: '' } },
    ], 1),
  }))
  await flushPromises()
  const article = desktop.get('article')
  const layout = article.attributes('style')
  const frame = article.get('iframe').element
  const maximize = button(article, 'Brix maximieren')
  await maximize.trigger('keydown', { key: 'Escape' })
  await maximize.trigger('click')
  expect(article.get('.brix-panel').classes()).toContain('brix-maximized')
  expect(desktop.get('.workspace-actions').attributes('inert')).toBeDefined()
  expect(desktop.findAll('article')[1].attributes('inert')).toBeDefined()
  expect(document.activeElement).toBe(maximize.element)
  expect(article.get('iframe').element).toBe(frame)
  await maximize.trigger('keydown', { key: 'Escape' })
  expect(document.activeElement).toBe(maximize.element)
  expect(article.get('.brix-panel').classes()).not.toContain('brix-maximized')

  await button(article, 'Brix einklappen').trigger('click')
  expect(article.get('.brix-collapsed-title').text()).toBe('Handball')
  expect(article.get('iframe').isVisible()).toBe(false)
  expect(article.get('iframe').element).toBe(frame)
  await button(article, 'Brix ausklappen').trigger('click')
  expect(article.get('iframe').isVisible()).toBe(true)
  expect(article.get('iframe').element).toBe(frame)
  await maximize.trigger('click')
  await button(article, 'Normale Brix-Größe wiederherstellen').trigger('click')
  expect(article.get('iframe').element).toBe(frame)
  expect(article.attributes('style')).toBe(layout)
  expect(desktop.findAll('article').map((brix) => brix.get('h2').text())).toEqual(['Handball', 'Notizen'])
})

test('saves column counts per tab, keeps defaults, and limits spans only in the layout', async () => {
  const configured = {
    revision: 3,
    tabs: [
      { id: 'legacy', title: 'Workspace', brix: [{ id: 'wide', type: 'markdown', width: 2, height: 2, config: { title: 'Breit', content: '' } }] },
      { id: 'other', title: 'Andere', columns: 5, brix: [] },
    ],
  }
  const fetch = vi.fn().mockResolvedValueOnce({ ok: true, json: async () => configured })
  fetch.mockImplementation(async (_, request) => {
    const { revision, tabs } = JSON.parse(request.body)
    return { ok: true, json: async () => ({ revision: revision + 1, tabs }) }
  })
  const desktop = render(fetch)
  await flushPromises()
  const grid = () => desktop.get('.workspace-grid').element.style
  expect(grid().getPropertyValue('--column-count')).toBe('2')
  expect(desktop.get('article').element.style.gridColumn).toBe('span 2')
  expect(desktop.find('input[name=columns]').exists()).toBe(false)
  await startEditing(desktop)
  const input = () => desktop.get('input[name=columns]')
  expect(input().element.value).toBe('2')
  for (const invalid of ['', '0', '1.5', '9007199254740992']) {
    await input().setValue(invalid)
    await desktop.get('form[aria-label="Tab-Raster"]').trigger('submit')
  }
  expect(fetch).toHaveBeenCalledTimes(1)
  await input().setValue('1')
  await desktop.get('form[aria-label="Tab-Raster"]').trigger('submit')
  await flushPromises()
  expect(grid().getPropertyValue('--column-count')).toBe('1')
  expect(grid().getPropertyValue('--track-count')).toBe('1')
  expect(desktop.get('article').element.style.gridColumn).toBe('span 1')
  expect(desktop.get('article').element.style.gridRow).toBe('span 1')
  expect(JSON.parse(fetch.mock.calls[1][1].body)).toEqual({
    revision: 3, tabs: [{ ...configured.tabs[0], columns: 1 }, configured.tabs[1]],
  })
  await desktop.findAll('[role=tab]')[1].trigger('click')
  expect(input().element.value).toBe('5')
  expect(grid().getPropertyValue('--column-count')).toBe('5')
  expect(grid().getPropertyValue('--track-count')).toBe('1')
  await input().setValue('9007199254740991')
  await desktop.get('form[aria-label="Tab-Raster"]').trigger('submit')
  await flushPromises()
  expect(grid().getPropertyValue('--column-count')).toBe('9007199254740991')
  expect(grid().getPropertyValue('--track-count')).toBe('1')
  await desktop.findAll('[role=tab]')[0].trigger('click')
  expect(input().element.value).toBe('1')
})

test('keeps the previous grid and the entered count when saving columns fails', async () => {
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => documentWith([]) })
    .mockResolvedValueOnce({ ok: false, status: 422, json: async () => ({ error: 'invalid_workspace' }) })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  const input = desktop.get('input[name=columns]')
  await input.setValue('5')
  await desktop.get('form[aria-label="Tab-Raster"]').trigger('submit')
  await flushPromises()
  expect(desktop.get('[role=alert]').text()).toContain('Eingaben')
  expect(input.element.value).toBe('5')
  expect(desktop.get('.workspace-grid').element.style.getPropertyValue('--column-count')).toBe('2')
})

test('keeps all tile actions in one bar above the editor and its settings', async () => {
  const item = { id: 'notes', type: 'markdown', appearance: { background: '#222222', text: '#ffffff' }, config: { title: 'Notiz', content: 'Inhalt' } }
  const desktop = render(vi.fn().mockResolvedValue({ ok: true, json: async () => documentWith([item]) }))
  await flushPromises()
  const tile = desktop.get('article')
  const actions = tile.get('[aria-label="Brix-Aktionen"]')
  expect(actions.findAll('button').map((control) => control.attributes('aria-label'))).toEqual(['Brix maximieren', 'Brix einklappen'])
  await startEditing(desktop)
  expect(actions.findAll('button').map((control) => control.attributes('aria-label'))).toEqual([
    'Brix maximieren', 'Brix einklappen', 'Brix bearbeiten', 'Brix nach oben verschieben', 'Brix nach unten verschieben', 'Brix entfernen',
  ])
  expect(tile.find('.markdown-form').exists()).toBe(false)
  await button(tile, 'Brix bearbeiten').trigger('click')
  const editor = tile.get('.brix-editor')
  expect(editor.get('form').exists()).toBe(true)
  expect(editor.get('details summary').text()).toBe('Brix-Einstellungen')
  expect(editor.get('input[type=color]').element.value).toBe('#222222')
  expect(tile.get('.markdown-note').text()).toContain('Inhalt')
  expect(actions.element.compareDocumentPosition(editor.element) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy()
})

test('saves three columns and limits only the effective tile width in smaller tabs', async () => {
  let stored = {
    revision: 1,
    tabs: [
      { id: 'wide', title: 'Breit', columns: 4, brix: [
        { id: 'notes', type: 'markdown', width: 2, config: { title: 'Notiz', content: '' } },
      ] },
      { id: 'narrow', title: 'Schmal', columns: 1, brix: [] },
    ],
  }
  const fetch = vi.fn(async (_, request) => {
    if (request) stored = { ...JSON.parse(request.body), revision: stored.revision + 1 }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  let desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  await desktop.get('[name=width]').setValue('3')
  await desktop.get('form[aria-label="Brix-Breite"]').trigger('submit')
  await flushPromises()
  expect(stored.tabs[0].brix[0].width).toBe(3)
  desktop.unmount()

  desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  expect(desktop.get('[name=width]').element.value).toBe('3')
  expect(desktop.get('article').element.style.gridColumn).toBe('span 3')
  await desktop.get('[name=columns]').setValue('2')
  await desktop.get('form[aria-label="Tab-Raster"]').trigger('submit')
  await flushPromises()
  expect(desktop.get('[name=width]').element.value).toBe('2')
  expect(desktop.get('article').element.style.gridColumn).toBe('span 2')
  expect(stored.tabs[0].brix[0].width).toBe(3)
  await desktop.get('[aria-label="Brix in Tab verschieben"]').setValue('narrow')
  await flushPromises()
  await button(desktop, 'Schmal').trigger('click')
  expect(desktop.get('[name=width]').element.value).toBe('1')
  expect(desktop.get('article').element.style.gridColumn).toBe('span 1')
  expect(stored.tabs[1].brix[0].width).toBe(3)
})

test('requests iframe grants for the current Brix with CSRF and handles rejected or persistent changes', async () => {
  const iframe = {
    id: 'embedded', type: 'embedded-application',
    config: { title: 'Dateien', url: 'https://files.example/docs', origin: 'https://files.example', frameStatus: 'pending' },
  }
  const pending = documentWith([iframe], 1)
  const always = documentWith([{ ...iframe, config: { ...iframe.config, frameStatus: 'allowed', frameUrl: '/api/frame?id=embedded' } }], 2)
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => pending })
    .mockResolvedValueOnce({ ok: false })
    .mockResolvedValueOnce({ ok: true, json: async () => ({ frameUrl: '/api/frame?id=embedded&once=grant' }) })
    .mockResolvedValueOnce({ ok: true, json: async () => always })
    .mockResolvedValueOnce({ ok: true, json: async () => pending })
  const desktop = render(fetch)
  await flushPromises()
  expect(desktop.find('iframe, article a').exists()).toBe(false)
  const click = async (label) => {
    await button(desktop, label).trigger('click')
    await flushPromises()
  }

  await click('Einmal laden')
  expect(desktop.get('[role=alert]').text()).toContain('iFrame-Freigabe')
  expect(desktop.find('iframe').exists()).toBe(false)
  expect(fetch.mock.calls[1][0]).toBe('/api/workspace/frame')
  expect(fetch.mock.calls[1][1]).toMatchObject({
    method: 'POST',
    headers: { 'X-CSRF-Token': 'token' },
    body: JSON.stringify({ id: 'embedded', action: 'once', origin: 'https://files.example' }),
  })

  await click('Einmal laden')
  expect(desktop.get('iframe').attributes('src')).toBe('/api/frame?id=embedded&once=grant')
  await click('In diesem Workspace immer laden')
  expect(desktop.get('iframe').attributes('src')).toBe('/api/frame?id=embedded')
  await click('Persönliche Freigabe widerrufen')
  expect(desktop.find('iframe, article a').exists()).toBe(false)
  expect(button(desktop, 'Einmal laden')).toBeDefined()
})

test('reports when instance policy prevents a new target and leaves the target draft editable', async () => {
  const brix = {
    id: 'embed', type: 'embedded-application',
    config: { title: 'Anwendung', url: '', frameStatus: 'empty' },
  }
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => documentWith([brix]) })
    .mockResolvedValueOnce({ ok: false, status: 422, json: async () => ({ error: 'iframe_blocked' }) })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  await button(desktop, 'Brix bearbeiten').trigger('click')
  await desktop.get('article [type=url]').setValue('https://files.example/app')
  await desktop.get('article .brix-editor form').trigger('submit')
  await flushPromises()
  expect(desktop.get('[role=alert]').text()).toContain('Instanzrichtlinie')
  expect(desktop.get('article [type=url]').element.value).toBe('https://files.example/app')
  expect(desktop.find('iframe').exists()).toBe(false)
})

test.each([
  { tabId: 'workspace', keepsEditedBrix: true },
  { tabId: 'workspace', keepsEditedBrix: false },
  { tabId: 'moved', keepsEditedBrix: true },
])('reconciles an open editor when a frame approval returns the current workspace ($tabId, keeps tile: $keepsEditedBrix)', async ({ tabId, keepsEditedBrix }) => {
  const frame = {
    id: 'embedded', type: 'embedded-application',
    config: { title: 'Dateien', url: 'https://files.example/docs', origin: 'https://files.example', frameStatus: 'pending' },
  }
  const note = { id: 'note', type: 'markdown', config: { title: 'Notiz', content: 'Alt' } }
  const page = documentWith([frame, note], 1)
  const approved = { ...frame, config: { ...frame.config, frameStatus: 'allowed', frameUrl: '/api/frame?id=embedded' } }
  const updated = {
    revision: 3,
    tabs: [{ id: tabId, title: 'Aktueller Tab', brix: keepsEditedBrix ? [approved, note] : [approved] }],
  }
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => page })
    .mockResolvedValueOnce({ ok: true, json: async () => updated })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  await button(desktop.findAll('article')[1], 'Brix bearbeiten').trigger('click')
  await desktop.get('.markdown-form input').setValue('Entwurf')
  await button(desktop, 'In diesem Workspace immer laden').trigger('click')
  await flushPromises()

  expect(desktop.get('[role=tab][aria-selected=true]').text()).toBe('Aktueller Tab')
  expect(desktop.get('iframe').attributes('src')).toBe('/api/frame?id=embedded')
  if (tabId === 'workspace' && keepsEditedBrix) {
    expect(desktop.get('.markdown-form input').element.value).toBe('Entwurf')
  } else {
    expect(desktop.find('.markdown-form').exists()).toBe(false)
    await button(desktop, 'Fertig').trigger('click')
    expect(desktop.find('.markdown-form').exists()).toBe(false)
    expect(button(desktop, 'Workspace bearbeiten')).toBeDefined()
  }
})

test('persists startup collapse separately from the active view and reapplies row spans when opened', async () => {
  const tiles = ['A', 'B', 'C', 'D', 'E'].map((title) => ({
    id: title, type: 'markdown', config: { title, content: 'Notiz ' + title },
  }))
  const initial = documentWith(tiles, 1)
  let stored = { ...initial, tabs: [{ ...initial.tabs[0], columns: 3 }] }
  const fetch = vi.fn(async (_url, request) => {
    if (request) stored = { ...JSON.parse(request.body), revision: stored.revision + 1 }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  let desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)

  const thirdTile = () => desktop.findAll('article')[2]
  expect(thirdTile().classes()).not.toContain('brix-spanning')
  await thirdTile().get('input[name="rowSpan"]').setValue('2')
  await thirdTile().get('form[aria-label="Brix-Rasterhöhe"]').trigger('submit')
  await flushPromises()
  await thirdTile().get('select[aria-label="Brix-Höhe"]').setValue('2')
  await flushPromises()
  await thirdTile().get('input[name="collapsedByDefault"]').setValue(true)
  await flushPromises()
  expect(stored.tabs[0].brix[2]).toMatchObject({ height: 2, rowSpan: 2, collapsedByDefault: true })
  expect(thirdTile().find('.brix-collapsed-title').exists()).toBe(false)
  expect(thirdTile().element.style.gridRow).toBe('span 2')
  expect(thirdTile().classes()).toContain('brix-spanning')

  desktop.unmount()
  desktop = render(fetch)
  await flushPromises()
  expect(thirdTile().get('.brix-collapsed-title').text()).toBe('C')
  expect(thirdTile().element.style.gridRow).toBe('span 1')
  expect(thirdTile().classes()).not.toContain('brix-spanning')
  const calls = fetch.mock.calls.length
  await button(thirdTile(), 'Brix ausklappen').trigger('click')
  expect(thirdTile().element.style.gridRow).toBe('span 2')
  expect(thirdTile().classes()).toContain('brix-spanning')
  await button(thirdTile(), 'Brix einklappen').trigger('click')
  expect(thirdTile().element.style.gridRow).toBe('span 1')
  expect(thirdTile().classes()).not.toContain('brix-spanning')
  expect(fetch.mock.calls).toHaveLength(calls)
  expect(stored.tabs[0].brix[2].collapsedByDefault).toBe(true)
})

test('supports an independent workspace preview with a shared toolbar and compact Brix titles', async () => {
  document.body.innerHTML = '<div id="preview-toolbar"></div>'
  const sample = documentWith([{
    id: 'example',
    type: 'embedded-application',
    config: { title: 'Preview application', url: '', frameStatus: 'empty' },
  }])
  sample.tabs.unshift({ id: 'first', title: 'First', brix: [] })
  const request = vi.fn().mockResolvedValue({ ok: true, json: async () => sample })
  const desktop = mount(Workspace, {
    attachTo: document.body,
    props: { request, initialTabId: 'workspace', toolbarTarget: '#preview-toolbar' },
    slots: { 'account-actions': () => h('button', 'Preview logout') },
  })
  await flushPromises()
  expect(request).toHaveBeenCalledWith('/api/workspace')
  expect(desktop.get('[aria-selected=true]').text()).toBe('Workspace')
  expect(desktop.get('.brix-actions h2').text()).toBe('Preview application')
  const toolbar = document.querySelector('#preview-toolbar')
  expect(toolbar.querySelector('button').getAttribute('aria-label')).toBe('Workspace bearbeiten')
  expect(toolbar.textContent).toContain('Preview logout')
})

test('protects layout, tab and independent settings drafts while navigating', async () => {
  const confirm = vi.fn().mockReturnValue(false)
  vi.stubGlobal('confirm', confirm)
  const desktop = render(vi.fn().mockResolvedValue({ ok: true, json: async () => documentWith([]) }))
  await flushPromises()
  await startEditing(desktop)
  const settings = desktop.get('.settings-tab')
  const columns = desktop.get('[name=columns]')
  await columns.setValue('4')
  await settings.trigger('click')
  expect(columns.element.value).toBe('4')
  expect(confirm).toHaveBeenCalledOnce()
  await columns.setValue('2')
  await button(desktop, 'Tab hinzufügen').trigger('click')
  await desktop.get('[name=tab-title]').setValue('Plan')
  await button(desktop, 'Fertig').trigger('click')
  expect(confirm).toHaveBeenCalledTimes(2)
  expect(desktop.get('[name=tab-title]').element.value).toBe('Plan')
  await button(desktop, 'Abbrechen').trigger('click')
  await settings.trigger('click')
  expect(desktop.findAll('.settings-card')).toHaveLength(3)
  await desktop.get('[name=language]').setValue('en')
  await button(desktop, 'Fertig').trigger('click')
  expect(confirm).toHaveBeenCalledTimes(3)
  await desktop.get('.settings-actions [data-icon=cancel]').trigger('click')
  expect(desktop.get('[name=language]').element.value).toBe('de')
  await desktop.get('[name=tileText]').setValue('#888888')
  await button(desktop, 'Workspace').trigger('click')
  expect(confirm).toHaveBeenCalledTimes(4)
  expect(desktop.get('[name=tileText]').element.value).toBe('#888888')
  confirm.mockReturnValue(true)
  await button(desktop, 'Workspace').trigger('click')
  expect(settings.attributes('aria-selected')).toBe('false')
})

test('leaves untouched tab names without prompting and keeps an implicit title on language changes', async () => {
  const confirm = vi.fn().mockReturnValue(false)
  vi.stubGlobal('confirm', confirm)
  const fetch = vi.fn().mockResolvedValue({ ok: true, json: async () => documentWith([]) })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  await button(desktop, 'Tab umbenennen').trigger('click')
  await desktop.get('.settings-tab').trigger('click')
  expect(confirm).not.toHaveBeenCalled()
  const user = desktop.get('form[aria-label="Benutzereinstellungen"]')
  expect(user.get('[role=status]').text()).toBe('')
  await user.get('[name=language]').setValue('en')
  expect(user.get('[role=status]').text()).toBe('Ungespeichert')
  await user.trigger('submit')
  expect(JSON.parse(fetch.mock.calls[1][1].body).settings).toEqual({ locale: 'en' })
})
