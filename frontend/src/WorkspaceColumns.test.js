import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import WorkspaceColumns from './WorkspaceColumns.vue'

test('saves tab columns explicitly within the safe integer range', async () => {
  const form = mount(WorkspaceColumns, { props: { columns: 2 } })
  const input = form.get('input[name=columns]')
  expect(form.attributes('aria-label')).toBe('Tab-Raster')
  expect(form.get('label').text()).toBe('Spalten')
  expect(input.element.value).toBe('2')
  expect(input.attributes('max')).toBe(String(Number.MAX_SAFE_INTEGER))
  expect(form.get('button[type=submit].icon-button[aria-label="Spalten speichern"]').exists()).toBe(true)
  for (const invalid of ['', '0', '1.5', '9007199254740992']) {
    await input.setValue(invalid)
    await form.trigger('submit')
    expect(form.emitted('save')).toBeUndefined()
  }
  await input.setValue(String(Number.MAX_SAFE_INTEGER))
  expect(form.emitted('save')).toBeUndefined()
  await form.trigger('submit')
  expect(form.emitted('save')).toEqual([[Number.MAX_SAFE_INTEGER]])
})

test('supports a custom numeric field and refreshes the value after a layout change', async () => {
  const form = mount(WorkspaceColumns, {
    props: { columns: 2, max: 5, name: 'width', label: 'Breite', formLabel: 'Brix-Breite', saveLabel: 'Breite speichern' },
  })
  const input = form.get('input[name=width]')
  expect(form.attributes('aria-label')).toBe('Brix-Breite')
  expect(form.get('label').text()).toBe('Breite')
  expect(input.attributes('max')).toBe('5')
  expect(form.get('button[type=submit]').attributes('aria-label')).toBe('Breite speichern')
  await input.setValue('6')
  await form.trigger('submit')
  expect(form.emitted('save')).toBeUndefined()
  await input.setValue('5')
  await form.trigger('submit')
  expect(form.emitted('save')).toEqual([[5]])
  await form.setProps({ max: 2 })
  expect(input.element.value).toBe('2')
  await form.setProps({ columns: 1, max: 1 })
  expect(input.element.value).toBe('1')
  await form.trigger('submit')
  expect(form.emitted('save')).toEqual([[5], [1]])
})
