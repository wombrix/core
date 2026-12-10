import { mount } from '@vue/test-utils'
import { afterEach, expect, test, vi } from 'vitest'
import App from './App.vue'
import logoUrl from './assets/logo.png'

afterEach(() => {
  vi.unstubAllEnvs()
})

test('shows the WomBrix desktop heading', () => {
  const desktop = mount(App)
  expect(desktop.get('main h1').text()).toBe('WomBrix')
})

test('offers the version at the logo without a separate version row', async () => {
  const desktop = mount(App)
  const logo = desktop.get('main header h1 + button')
  expect(logo.get('img').attributes('src')).toBe(logoUrl)
  expect(logo.attributes('aria-label')).toBe('WomBrix dev')
  expect(logo.get('.logo-version').text()).toBe('WomBrix dev')
  expect(logo.attributes('data-pinned')).toBe('false')
  await logo.trigger('pointerenter', { pointerType: 'mouse' })
  expect(logo.attributes('data-hovered')).toBe('true')
  await logo.trigger('pointerenter', { pointerType: 'touch' })
  expect(logo.attributes('data-hovered')).toBe('false')
  await logo.trigger('click')
  expect(logo.attributes('data-pinned')).toBe('true')
  await logo.trigger('click')
  expect(logo.attributes('data-dismissed')).toBe('true')
  await logo.trigger('pointerleave')
  expect(logo.attributes('data-dismissed')).toBe('false')
  await logo.trigger('click')
  await logo.trigger('keydown', { key: 'Escape' })
  expect(logo.attributes('data-pinned')).toBe('false')
  expect(logo.attributes('data-dismissed')).toBe('true')
  await logo.trigger('focusout')
  expect(logo.attributes('data-dismissed')).toBe('false')
  expect(desktop.find('.workspace-version, footer').exists()).toBe(false)
})

test('shows the image version in the header at the browser entry point', async () => {
  vi.stubEnv('VITE_WOMBRIX_VERSION', '1.2.3')
  document.body.innerHTML = '<div id="app"></div>'
  await import('./main.js')

  expect(document.querySelector('#app h1').textContent).toBe('WomBrix')
  expect(document.querySelector('#app .workspace-logo')?.getAttribute('aria-label')).toBe('WomBrix 1.2.3')
})
