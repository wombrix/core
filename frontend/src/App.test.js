import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import App from './App.vue'

test('shows the WomBrix desktop heading', () => {
  const desktop = mount(App)
  expect(desktop.get('main h1').text()).toBe('WomBrix deliberate CI failure')
})

test('mounts the desktop into the application root', async () => {
  document.body.innerHTML = '<div id="app"></div>'
  await import('./main.js')
  expect(document.querySelector('#app h1').textContent).toBe('WomBrix')
})
