import { mount } from '@vue/test-utils'
import { afterEach, expect, test, vi } from 'vitest'
import App from './App.vue'

afterEach(() => {
  vi.unstubAllEnvs()
})

test('shows the WomBrix desktop heading', () => {
  const desktop = mount(App)
  expect(desktop.get('main h1').text()).toBe('WomBrix')
})

test('identifies a development build when no release version is supplied', () => {
  const desktop = mount(App)
  expect(desktop.get('footer').text()).toBe('Version dev')
})

test('shows the image version in the footer at the browser entry point', async () => {
  vi.stubEnv('VITE_WOMBRIX_VERSION', '1.2.3')
  document.body.innerHTML = '<div id="app"></div>'
  await import('./main.js')

  expect(document.querySelector('#app h1').textContent).toBe('WomBrix')
  expect(document.querySelector('#app footer')?.textContent.trim()).toBe('Version 1.2.3')
})
