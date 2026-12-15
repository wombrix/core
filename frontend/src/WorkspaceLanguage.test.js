import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, test, vi } from 'vitest'
import Workspace from './Workspace.vue'
import { applyLanguage } from './i18n.js'

enableAutoUnmount(afterEach)

afterEach(() => {
  document.body.innerHTML = ''
  applyLanguage('de')
  vi.unstubAllGlobals()
})

test('applies the saved account language to existing content, actions and import confirmation', async () => {
  let saved = {
    revision: 1,
    settings: { title: 'Mein persönliches Dashboard' },
    tabs: [{
      id: 'tab',
      title: 'Meine Inhalte',
      brix: [{
        id: 'frame',
        type: 'embedded-application',
        config: { title: 'Meine Anwendung', url: '', frameStatus: 'empty' },
      }],
    }],
  }
  vi.stubGlobal('fetch', vi.fn(async (_url, request) => {
    if (request?.method === 'PUT') saved = { ...JSON.parse(request.body), revision: saved.revision + 1 }
    return { ok: true, json: async () => saved }
  }))
  vi.stubGlobal('confirm', vi.fn().mockReturnValue(false))
  document.body.innerHTML = '<form action="/logout"><input name="csrf" value="token"><button></button></form>'
  let desktop = mount(Workspace, { attachTo: document.body })
  await flushPromises()
  await desktop.get('[aria-label="Workspace bearbeiten"]').trigger('click')
  await desktop.get('[aria-label="Workspace-Einstellungen"]').trigger('click')
  await desktop.get('[name=language]').setValue('en')
  await desktop.get('form[aria-label="Benutzereinstellungen"]').trigger('submit')
  await flushPromises()
  expect(saved.settings).toEqual({ locale: 'en', title: 'Mein persönliches Dashboard' })
  expect(document.documentElement.lang).toBe('en')
  expect(desktop.get('h1').text()).toBe('Mein persönliches Dashboard')
  expect(desktop.get('[aria-label="Workspace settings"]').attributes('data-tooltip')).toBe('Workspace settings')
  expect(desktop.get('form[aria-label="User settings"]').text()).toContain('English')

  const archive = desktop.get('[name=archive]')
  Object.defineProperty(archive.element, 'files', { value: [new File(['test'], 'workspace.zip')] })
  await archive.trigger('change')
  desktop.get('dialog').element.showModal = vi.fn()
  await desktop.get('form[aria-label="Import workspace"]').trigger('submit')
  expect(desktop.get("dialog").text()).toContain('Replace workspace “Mein persönliches Dashboard”? Its current content will be overwritten.')

  await desktop.findAll('[role=tab]').find(tab => tab.text() === 'Meine Inhalte').trigger('click')
  expect(desktop.get('article h2').text()).toBe('Meine Anwendung')
  await desktop.get('[aria-label="Edit Brix"]').trigger('click')
  await desktop.get('article input[type=url]').setValue('http://work.example')
  expect(desktop.get('article [role=status]').text()).toContain('Enter a complete HTTPS address')
  desktop.unmount()

  applyLanguage('de')
  desktop = mount(Workspace, { attachTo: document.body })
  await flushPromises()
  expect(desktop.get('[aria-label="Edit workspace"]').exists()).toBe(true)
  expect(document.querySelector('form[action="/logout"] button').getAttribute('aria-label')).toBe('Log out')
})
