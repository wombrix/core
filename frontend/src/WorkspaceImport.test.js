import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, test, vi } from 'vitest'
import Workspace from './Workspace.vue'

enableAutoUnmount(afterEach)

afterEach(() => {
  vi.unstubAllGlobals()
  document.body.innerHTML = ''
})

const original = { revision: 3, settings: { title: 'Alt' }, tabs: [{ id: 'old', title: 'Alt', brix: [] }] }
const imported = { revision: 4, settings: { title: 'Importiert' }, tabs: [{ id: 'new', title: 'Neuer Tab', brix: [] }] }

async function submit(response) {
  document.body.innerHTML = '<form action="/logout"><input name="csrf" value="token"></form>'
  const fetch = vi.fn()
    .mockResolvedValueOnce({ ok: true, json: async () => original })
    .mockResolvedValueOnce(response)
  vi.stubGlobal('fetch', fetch)
  vi.stubGlobal('confirm', vi.fn().mockReturnValue(true))
  const desktop = mount(Workspace, { attachTo: document.body })
  await flushPromises()
  await desktop.get('[aria-label="Workspace bearbeiten"]').trigger('click')
  await desktop.get('[aria-label="Workspace-Einstellungen"]').trigger('click')
  const archive = new File(['ZIP'], 'workspace.zip')
  const field = desktop.get('[name=archive]')
  Object.defineProperty(field.element, 'files', { value: [archive] })
  await field.trigger('change')
  const dialog = desktop.get('dialog')
  dialog.element.showModal = vi.fn()
  dialog.element.close = vi.fn()
  await desktop.get('form[aria-label="Workspace importieren"]').trigger('submit')
  expect(fetch).toHaveBeenCalledTimes(1)
  await dialog.get('.btn-danger').trigger('click')
  await flushPromises()
  const [url, options] = fetch.mock.calls[1]
  expect(url).toBe('/api/workspace/import')
  expect(options.method).toBe('POST')
  expect(options.headers).toEqual({ 'X-CSRF-Token': 'token' })
  expect(options.body.get('archive')).toBe(archive)
  expect(options.body.get('revision')).toBe('3')
  return desktop
}

test('replaces the authenticated workspace and returns to the first imported tab', async () => {
  const desktop = await submit({ ok: true, status: 200, json: async () => imported })
  expect(desktop.get('h1').text()).toBe('Importiert')
  expect(desktop.get('[role=tab]').text()).toBe('Neuer Tab')
  expect(desktop.get('[role=status]').text()).toBe('Workspace importiert.')
  expect(desktop.find('form[aria-label="Workspace importieren"]').exists()).toBe(false)
})

test.each([
  [409, 'anderen Fenster'],
  [422, 'ungültig oder unvollständig'],
  [503, 'nicht abgeschlossen'],
])('preserves the displayed workspace when the server returns %s', async (status, error) => {
  const desktop = await submit({ ok: false, status })
  expect(desktop.get('h1').text()).toBe('Alt')
  expect(desktop.get('[role=alert]').text()).toContain(error)
  expect(desktop.get('form[aria-label="Workspace importieren"]').exists()).toBe(true)
})
