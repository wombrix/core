import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, test, vi } from 'vitest'
import App from './App.vue'

enableAutoUnmount(afterEach)
afterEach(() => {
  vi.unstubAllGlobals()
  document.body.innerHTML = ''
})

function render(fetch) {
  vi.stubGlobal('createImageBitmap', vi.fn().mockResolvedValue({ close() {} }))
  document.body.innerHTML = '<form action="/logout"><input name="csrf" value="token"></form>'
  vi.stubGlobal('fetch', fetch)
  return mount(App, { attachTo: document.body })
}

test('saves and reloads workspace colors and restores defaults without changing the title', async () => {
  let stored = {
    revision: 1,
    settings: { title: 'Arbeit' },
    tabs: [{ id: 'tab', title: 'Mein Tab', brix: [
      { id: 'notes', type: 'markdown', config: { title: 'Notiz', content: 'Hallo' } },
    ] }],
  }
  const fetch = vi.fn(async (_, request) => {
    if (request) {
      const updated = JSON.parse(request.body)
      stored = { ...updated, revision: updated.revision + 1 }
    }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  const app = render(fetch)
  await flushPromises()
  const palette = () => app.get('.workspace-surface').element.style
  expect(palette().getPropertyValue('--brix-background')).toBe('#fffcf6')
  await app.get('.workspace-actions button').trigger('click')
  await app.findAll('[role=tab]').find((tab) => tab.attributes('aria-label') === 'Workspace-Einstellungen').trigger('click')
  await app.get('[name=tileBackground]').setValue('#ffeecc')
  await app.get('form[aria-label="Design & Farben"]').trigger('submit')
  await flushPromises()
  expect(stored.settings).toMatchObject({ title: 'Arbeit', theme: { tileBackground: '#ffeecc' } })
  expect(palette().getPropertyValue('--brix-background')).toBe('#ffeecc')
  app.unmount()
  const reopened = render(fetch)
  await flushPromises()
  expect(reopened.get('h1').text()).toBe('Arbeit')
  expect(reopened.get('.workspace-surface').element.style.getPropertyValue('--brix-background')).toBe('#ffeecc')
  await reopened.get('.workspace-actions button').trigger('click')
  await reopened.findAll('[role=tab]').find((tab) => tab.attributes('aria-label') === 'Workspace-Einstellungen').trigger('click')
  await reopened.get('[data-icon=restore]').trigger('click')
  await reopened.get('.appearance').trigger('submit')
  await flushPromises()
  expect(stored.settings).toEqual({ title: 'Arbeit', theme: {} })
  expect(reopened.get('.workspace-surface').element.style.getPropertyValue('--brix-background')).toBe('#fffcf6')
})

test('replaces and removes the workspace image without resetting colors', async () => {
  const prior = 'data:image/png;base64,abc'
  let stored = {
    revision: 1,
    settings: { theme: { background: '#eeccaa' }, backgroundImage: prior },
    tabs: [{ id: 'tab', title: 'Mein Tab', brix: [] }],
  }
  const fetch = vi.fn(async (_, request) => {
    if (request) stored = { ...JSON.parse(request.body), revision: stored.revision + 1 }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  const control = new File(['picture'], 'background.png', { type: 'image/png' })
  const app = render(fetch)
  await flushPromises()
  expect(app.get('.workspace-surface').element.style.backgroundImage).toContain(prior)
  await app.get('.workspace-actions button').trigger('click')
  await app.findAll('[role=tab]').find((tab) => tab.attributes('aria-label') === 'Workspace-Einstellungen').trigger('click')
  const input = app.get('input[type=file]')
  Object.defineProperty(input.element, 'files', { value: [control] })
  await input.trigger('change')
  await vi.waitFor(() => expect(app.get('.appearance img').attributes('src')).toContain('cGljdHVyZQ=='))
  await app.get('.appearance').trigger('submit')
  await vi.waitFor(() => expect(stored.settings.backgroundImage).toBe('data:image/png;base64,cGljdHVyZQ=='))
  expect(app.get('.workspace-surface').element.style.backgroundImage).toContain(stored.settings.backgroundImage)
  await app.findAll('button').find((button) => button.attributes('aria-label') === 'Bild entfernen').trigger('click')
  await app.get('.appearance').trigger('submit')
  await flushPromises()
  expect(stored.settings).toEqual({ theme: { background: '#eeccaa' }, backgroundImage: null })
  expect(app.get('.workspace-surface').element.style.backgroundImage).toBe('none')
  expect(app.get('.workspace-surface').element.style.getPropertyValue('--workspace-background')).toBe('#eeccaa')
})

test('overrides Kachel colors and images independently and returns to inheritance', async () => {
  let stored = {
    revision: 1,
    settings: { theme: { tileBackground: '#ffeecc', tileText: '#000000' } },
    tabs: [{ id: 'tab', title: 'Mein Tab', brix: [
      { id: 'one', type: 'markdown', config: { title: 'Erste', content: 'Hallo' } },
      { id: 'two', type: 'markdown', config: { title: 'Zweite', content: 'Hallo' } },
    ] }],
  }
  const fetch = vi.fn(async (_, request) => {
    if (request) stored = { ...JSON.parse(request.body), revision: stored.revision + 1 }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  const app = render(fetch)
  await flushPromises()
  await app.get('.workspace-actions button').trigger('click')
  const [first, second] = app.findAll('article')
  await first.get('details summary').trigger('click')
  await first.findAll('input[type=color]')[0].setValue('#003366')
  await flushPromises()
  expect(stored.tabs[0].brix[0].appearance).toEqual({ background: '#003366' })
  expect(stored.tabs[0].brix[1]).not.toHaveProperty('appearance')
  const firstStyle = first.find('.brix-panel').exists() ? first.get('.brix-panel').element.style : first.element.style
  expect(firstStyle.getPropertyValue('--tile-background')).toBe('#003366')
  expect(second.findAll('input[type=color]')[0].element.value).toBe('#ffeecc')

  const input = first.get('input[type=file]')
  Object.defineProperty(input.element, 'files', { value: [new File(['tile'], 'tile.png', { type: 'image/png' })] })
  await input.trigger('change')
  await vi.waitFor(() => expect(stored.tabs[0].brix[0].appearance.image).toBe('data:image/png;base64,dGlsZQ=='))
  expect(firstStyle.backgroundImage).toContain('dGlsZQ==')
  const button = (label) => first.findAll('button').find((control) => (control.attributes('aria-label') ?? control.text()) === label)
  await button('Bild entfernen').trigger('click')
  await flushPromises()
  await button('Brix-Hintergrund erben').trigger('click')
  await flushPromises()
  expect(stored.tabs[0].brix[0].appearance).toEqual({ background: null, image: null })
  expect(first.findAll('input[type=color]')[0].element.value).toBe('#ffeecc')
  expect(second.findAll('input[type=color]')[0].element.value).toBe('#ffeecc')
})

test('applies saved designs and preserves explicit appearance, layout and collapsed state', async () => {
  const tabs = [{ id: 'tab', title: 'Arbeit', columns: 3, brix: [
    { id: 'custom', type: 'markdown', width: 2, rowSpan: 2, config: { title: 'Notiz', content: 'Hallo' },
      appearance: { background: '#003366', text: '#ffffff', image: 'data:image/png;base64,abc' } },
    { id: 'inherited', type: 'markdown', config: { title: 'Links', content: 'Hallo' } },
  ] }]
  const theme = { background: '#eeccaa' }
  let stored = { revision: 1, settings: { theme, design: 'retired-design' }, tabs }
  const fetch = vi.fn(async (_, request) => {
    if (request) stored = { ...JSON.parse(request.body), revision: stored.revision + 1 }
    return { ok: true, json: async () => structuredClone(stored) }
  })
  const app = render(fetch)
  await flushPromises()
  expect(app.get('.workspace-design').attributes('data-design')).toBe('wombrix')
  await app.get('article button[aria-expanded]').trigger('click')
  await app.get('.workspace-actions button').trigger('click')
  await app.get('.settings-tab').trigger('click')
  expect(app.findAll('.design-sample h2').map(node => node.text())).toEqual(['Projektübersicht', 'Projektübersicht'])
  expect(app.findAll('.design-sample[inert]')).toHaveLength(2)
  const save = app.get('.appearance .btn-primary')
  expect(save.element.disabled).toBe(true)
  await app.get('[name=design][value=compact]').setValue()
  expect(save.element.disabled).toBe(false)
  expect(app.get('.workspace-design').attributes('data-design')).toBe('wombrix')
  await app.get('form:has([name=design])').trigger('submit')
  await flushPromises()

  expect(stored.settings).toEqual({ theme, design: 'compact' })
  expect(stored.tabs).toEqual(tabs)
  expect(app.get('.workspace-design').attributes('data-design')).toBe('compact')
  expect(save.element.disabled).toBe(true)
  const surface = app.get('.workspace-surface').element.style
  expect(surface.getPropertyValue('--workspace-background')).toBe(theme.background)
  expect(surface.getPropertyValue('--brix-background')).toBe('#ffffff')
  await app.get('button[role=tab]:not(.settings-tab)').trigger('click')
  expect(app.get('article button[aria-expanded]').attributes('aria-expanded')).toBe('false')
  expect(app.get('article .brix-panel').element.style.getPropertyValue('--tile-background')).toBe('#003366')
  expect(app.get('article .brix-panel').element.style.backgroundImage).toContain('data:image/png;base64,abc')
  expect(app.get('article').element.style.gridColumn).toBe('span 2')
  app.unmount()
  const reopened = render(fetch)
  await flushPromises()
  expect(reopened.get('.workspace-design').attributes('data-design')).toBe('compact')
})
