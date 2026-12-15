import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import BrixColors from './BrixColors.vue'

test('inherits missing colors and changes only the selected override', async () => {
  const component = mount(BrixColors, { props: {
    appearance: { background: '#9a002f' },
    theme: { tileBackground: '#ffffff', tileText: '#000000' },
  } })
  expect(component.findAll('label').map((field) => field.text())).toEqual(['Brix-Hintergrund #9a002f', 'Brix-Text #000000'])
  expect(component.findAll('input').map((field) => field.element.value)).toEqual(['#9a002f', '#000000'])
  expect(component.findAll('button').map((field) => field.element.disabled)).toEqual([false, true])
  await component.findAll('input')[1].setValue('#003366')
  await component.findAll('button')[0].trigger('click')
  expect(component.emitted('change')).toEqual([[{ text: '#003366' }], [{ background: null }]])
})
