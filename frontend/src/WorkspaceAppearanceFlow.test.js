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
  expect(palette().getPropertyValue('--brix-background')).toBe('#ffffff')
  await app.get('header button').trigger('click')
  await app.findAll('[role=tab]').find((tab) => tab.text() === 'Einstellungen').trigger('click')
  await app.get('[name=tileBackground]').setValue('#ffeecc')
  await app.get('form[aria-label="Workspace-Farben"]').trigger('submit')
  await flushPromises()
  expect(stored.settings).toMatchObject({ title: 'Arbeit', theme: { tileBackground: '#ffeecc' } })
  expect(palette().getPropertyValue('--brix-background')).toBe('#ffeecc')
  app.unmount()
  const reopened = render(fetch)
  await flushPromises()
  expect(reopened.get('h1').text()).toBe('Arbeit')
  expect(reopened.get('.workspace-surface').element.style.getPropertyValue('--brix-background')).toBe('#ffeecc')
  await reopened.get('header button').trigger('click')
  await reopened.findAll('[role=tab]').find((tab) => tab.text() === 'Einstellungen').trigger('click')
  await reopened.get('form[aria-label="Workspace-Farben"] button[type=button]').trigger('click')
  await flushPromises()
  expect(stored.settings).toEqual({ title: 'Arbeit', theme: {} })
  expect(reopened.get('.workspace-surface').element.style.getPropertyValue('--brix-background')).toBe('#ffffff')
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
  await app.get('header button').trigger('click')
  await app.findAll('[role=tab]').find((tab) => tab.text() === 'Einstellungen').trigger('click')
  const input = app.get('input[type=file]')
  Object.defineProperty(input.element, 'files', { value: [control] })
  await input.trigger('change')
  await vi.waitFor(() => expect(stored.settings.backgroundImage).toBe('data:image/png;base64,cGljdHVyZQ=='))
  expect(app.get('.workspace-surface').element.style.backgroundImage).toContain(stored.settings.backgroundImage)
  await app.findAll('button').find((button) => button.text() === 'Bild entfernen').trigger('click')
  await flushPromises()
  expect(stored.settings).toEqual({ theme: { background: '#eeccaa' }, backgroundImage: null })
  expect(app.get('.workspace-surface').element.style.backgroundImage).toBe('none')
  expect(app.get('.workspace-surface').element.style.getPropertyValue('--workspace-background')).toBe('#eeccaa')
})
