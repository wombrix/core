import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, test, vi } from 'vitest'
import Workspace from './Workspace.vue'

enableAutoUnmount(afterEach)

afterEach(() => {
  vi.unstubAllGlobals()
  document.body.innerHTML = ''
})

function render(fetch) {
  document.body.innerHTML = '<form action="/logout"><input name="csrf" value="token"></form>'
  vi.stubGlobal('fetch', fetch)
  return mount(Workspace, { attachTo: document.body })
}

function button(wrapper, label) {
  return wrapper.findAll('button').find((control) => (control.attributes('aria-label') ?? control.text()) === label)
}

async function startEditing(desktop) {
  const control = button(desktop, 'Workspace bearbeiten')
  expect(control.element.closest('fieldset').disabled).toBe(false)
  expect(desktop.find('[role=alert]').exists()).toBe(false)
  await control.trigger('click')
}

test('loads a workspace and saves adding, editing, reordering and removing independent collections', async () => {
  const fetch = vi.fn().mockResolvedValueOnce({ ok: true, json: async () => ({ revision: 3, brix: [] }) })
  fetch.mockImplementation(async (_, request) => {
    const { revision, brix } = JSON.parse(request.body)
    return { ok: true, status: 200, json: async () => ({ revision: revision + 1, brix }) }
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
  const edit = button(first, 'Bearbeiten')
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

  await first.get('select[aria-label="Brix-Größe"]').setValue('2')
  await flushPromises()
  expect(desktop.findAll('article')[0].attributes('style')).toContain('span 2')
  expect(JSON.parse(fetch.mock.calls.at(-1)[1].body).brix[0].width).toBe(2)

  await first.get('select[aria-label="Brix-Höhe"]').setValue('2')
  await flushPromises()
  expect(desktop.findAll('article')[0].element.style.gridRow).toBe('span 2')
  expect(JSON.parse(fetch.mock.calls.at(-1)[1].body).brix[0].height).toBe(2)

  await button(desktop.findAll('article')[0], 'Nach unten').trigger('click')
  await flushPromises()
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Meine Links', 'Arbeit'])
  await button(desktop.findAll('article')[1], 'Nach oben').trigger('click')
  await flushPromises()
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Arbeit', 'Meine Links'])
  await button(first, 'Bearbeiten').trigger('click')
  await first.get('[name=collection-title]').setValue('Entwurf')
  const confirm = vi.fn().mockReturnValue(false)
  vi.stubGlobal('confirm', confirm)
  const removed = desktop.findAll('article')[1]
  await button(removed, 'Brix maximieren').trigger('click')
  await button(removed, 'Brix entfernen').trigger('click')
  await flushPromises()
  expect(confirm).not.toHaveBeenCalled()
  expect(desktop.get('header').attributes('inert')).toBeUndefined()
  expect(first.get('[name=collection-title]').element.value).toBe('Entwurf')
  expect(desktop.findAll('h2').map((title) => title.text())).toEqual(['Arbeit'])
})

test('reports loading and saving errors without discarding the loaded workspace', async () => {
  const failed = render(vi.fn().mockResolvedValue({
    ok: false, json: async () => ({ revision: 1, brix: [] }),
  }))
  await flushPromises()
  expect(failed.get('[role=alert]').text()).toContain('geladen')
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => ({ revision: 0, brix: [] }) })
    .mockResolvedValueOnce({ ok: false, status: 409 })
    .mockResolvedValueOnce({ ok: false, status: 500, json: async () => ({ revision: 1, brix: [] }) })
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
  const fetch = vi.fn().mockResolvedValueOnce({ ok: true, json: async () => ({ revision: 3, brix: [] }) })
  fetch.mockImplementation(async (_, request) => {
    const { revision, brix } = JSON.parse(request.body)
    return { ok: true, status: 200, json: async () => ({ revision: revision + 1, brix }) }
  })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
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

test('opens a populated workspace in view mode and preserves content and layout when reopened', async () => {
  let stored = {
    revision: 1,
    brix: [{
      id: 'existing', type: 'link-collection', width: 2, height: 2,
      config: { title: 'Arbeit', links: [{ title: 'Projekt', url: 'https://example.org/', icon: '' }] },
    }],
  }
  const fetch = vi.fn(async (_, request) => {
    if (request) {
      const { revision, brix } = JSON.parse(request.body)
      stored = { revision: revision + 1, brix }
    }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  const desktop = render(fetch)
  await flushPromises()
  const link = desktop.get('article a')
  expect(link.attributes('href')).toBe('https://example.org/')
  expect(link.attributes('target')).toBe('_blank')
  expect(desktop.get('header').findAll('button').map((control) => control.attributes('aria-label'))).toEqual(['Workspace bearbeiten'])
  expect(desktop.find('article form, article select, summary').exists()).toBe(false)
  const article = desktop.get('article')
  expect(article.element.style.gridColumn).toBe('span 2')
  expect(article.element.style.gridRow).toBe('span 2')
  await startEditing(desktop)
  expect(desktop.get('article a').element).toBe(link.element)
  expect(desktop.find('article form').exists()).toBe(false)
  expect(desktop.get('summary').text()).toBe('Brix hinzufügen')
  await desktop.get('summary').trigger('click')
  await button(desktop, 'Text und Markdown hinzufügen').trigger('click')
  await flushPromises()
  await article.get('[aria-label="Brix-Größe"]').setValue('1')
  await flushPromises()
  await button(desktop, 'Fertig').trigger('click')
  expect(desktop.get('header').findAll('button').map((control) => control.attributes('aria-label'))).toEqual(['Workspace bearbeiten'])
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
    .mockResolvedValueOnce({ ok: true, json: async () => ({
      revision: 1, brix: [
        { id: 'notes', type: 'markdown', config: { title: 'Notizen', content: 'Alt' } },
        { id: 'links', type: 'link-collection', config: { title: 'Links', links: [] } },
      ],
    }) })
    .mockResolvedValueOnce({ ok: false, status: 422 })
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  const [notes, links] = desktop.findAll('article')
  await button(notes, 'Bearbeiten').trigger('click')
  await button(notes, 'Markdown-Quelltext').trigger('click')
  await notes.get('textarea').setValue('Entwurf')
  await notes.get('form').trigger('submit')
  await flushPromises()
  expect(desktop.get('[role=alert]').text()).toContain('Eingaben')
  expect(notes.get('textarea').element.value).toBe('Entwurf')
  confirm.mockReturnValue(false)
  await button(desktop, 'Fertig').trigger('click')
  await button(links, 'Bearbeiten').trigger('click')
  await button(notes, 'Brix entfernen').trigger('click')
  expect(confirm).toHaveBeenCalledTimes(3)
  expect(confirm).toHaveBeenCalledWith('Ungespeicherte Eingaben verwerfen?')
  expect(fetch).toHaveBeenCalledTimes(2)
  expect(desktop.findAll('article form')).toHaveLength(1)
  expect(notes.get('textarea').element.value).toBe('Entwurf')
  confirm.mockReturnValue(true)
  await button(links, 'Bearbeiten').trigger('click')
  expect(desktop.findAll('article form')).toHaveLength(1)
  expect(links.find('form').exists()).toBe(true)
  expect(desktop.find('[role=alert]').exists()).toBe(false)
  await button(notes, 'Bearbeiten').trigger('click')
  await button(notes, 'Markdown-Quelltext').trigger('click')
  expect(notes.get('textarea').element.value).toBe('Alt')
  await notes.get('textarea').setValue('Verwerfen')
  await button(desktop, 'Fertig').trigger('click')
  expect(confirm).toHaveBeenCalledTimes(5)
  expect(desktop.find('article form').exists()).toBe(false)
  expect(notes.text()).toContain('Alt')
})

test('keeps the active draft on layout changes and a failed removal, then clears it after removal', async () => {
  const confirm = vi.fn().mockReturnValue(true)
  vi.stubGlobal('confirm', confirm)
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => ({
      revision: 1, brix: [
        { id: 'notes', type: 'markdown', config: { title: 'Notizen', content: 'Alt' } },
        { id: 'links', type: 'link-collection', config: { title: 'Links', links: [] } },
      ],
    }) })
    .mockImplementationOnce(async (_, request) => ({
      ok: true, json: async () => ({ revision: 2, brix: JSON.parse(request.body).brix }),
    }))
    .mockResolvedValueOnce({ ok: false, status: 500 })
    .mockImplementationOnce(async (_, request) => ({
      ok: true, json: async () => ({ revision: 3, brix: JSON.parse(request.body).brix }),
    }))
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  const [notes] = desktop.findAll('article')
  await button(notes, 'Bearbeiten').trigger('click')
  await button(notes, 'Markdown-Quelltext').trigger('click')
  await notes.get('textarea').setValue('Entwurf')
  await notes.get('[aria-label="Brix-Größe"]').setValue('2')
  await flushPromises()
  expect(notes.get('textarea').element.value).toBe('Entwurf')
  expect(JSON.parse(fetch.mock.calls[1][1].body).brix[0].config.content).toBe('Alt')
  await button(notes, 'Brix entfernen').trigger('click')
  await flushPromises()
  expect(confirm).toHaveBeenCalledTimes(1)
  expect(notes.get('textarea').element.value).toBe('Entwurf')
  await button(notes, 'Brix entfernen').trigger('click')
  await flushPromises()
  expect(desktop.findAll('h2').map((heading) => heading.text())).toEqual(['Links'])
  const links = desktop.get('article')
  await button(links, 'Bearbeiten').trigger('click')
  await links.get('[name=collection-title]').setValue('Entwurf')
  await links.get('[name=collection-title]').setValue('Links')
  await button(desktop, 'Fertig').trigger('click')
  expect(confirm).toHaveBeenCalledTimes(2)
  expect(desktop.find('article form').exists()).toBe(false)
})

test('disables write controls while a workspace save is pending and enables them afterward', async () => {
  let complete
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => ({ revision: 0, brix: [] }) })
    .mockImplementationOnce(() => new Promise((resolve) => { complete = resolve }))
  const desktop = render(fetch)
  await flushPromises()
  await startEditing(desktop)
  await button(desktop, 'Text und Markdown hinzufügen').trigger('click')
  expect(desktop.get('fieldset').element.disabled).toBe(true)
  complete({ ok: true, json: async () => ({ revision: 1, brix: [] }) })
  await flushPromises()
  expect(desktop.get('fieldset').element.disabled).toBe(false)
  expect(button(desktop, 'Fertig')).toBeDefined()
})

test('labels the icon actions and keeps edit actions in the correct toolbar', async () => {
  const desktop = render(vi.fn().mockResolvedValue({
    ok: true, json: async () => ({ revision: 1, brix: [
      { id: 'notes', type: 'markdown', config: { title: 'Notizen', content: '' } },
    ] }),
  }))
  await flushPromises()
  function checkIcon(scope, label) {
    const control = button(scope, label)
    expect(control.attributes('aria-label')).toBe(label)
    expect(control.attributes('title')).toBe(label)
    expect(control.classes()).toContain('icon-button')
    expect(control.get('svg').attributes('aria-hidden')).toBe('true')
    expect(control.text()).toBe('')
  }
  checkIcon(desktop.get('header'), 'Workspace bearbeiten')
  expect(button(desktop.get('article'), 'Bearbeiten')).toBeUndefined()
  await startEditing(desktop)
  checkIcon(desktop.get('header'), 'Fertig')
  for (const label of ['Bearbeiten', 'Nach oben', 'Nach unten', 'Brix entfernen']) {
    checkIcon(desktop.get('article'), label)
  }
})

test('maximizes, restores, and collapses a Brix without moving or replacing its iframe', async () => {
  const desktop = render(vi.fn().mockResolvedValue({
    ok: true, json: async () => ({ revision: 1, brix: [
      { id: 'embedded', type: 'embedded-application', width: 2, height: 2,
        config: { title: 'Handball', url: 'https://handball.example/' } },
      { id: 'notes', type: 'markdown', config: { title: 'Notizen', content: '' } },
    ] }),
  }))
  await flushPromises()
  const article = desktop.get('article')
  const layout = article.attributes('style')
  const frame = article.get('iframe').element
  const maximize = button(article, 'Brix maximieren')
  await maximize.trigger('keydown', { key: 'Escape' })
  await maximize.trigger('click')
  expect(article.get('.brix-panel').classes()).toContain('brix-maximized')
  expect(desktop.get('header').attributes('inert')).toBeDefined()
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
