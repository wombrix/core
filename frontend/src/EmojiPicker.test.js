import { enableAutoUnmount, mount } from '@vue/test-utils'
import { afterEach, expect, test } from 'vitest'
import EmojiPicker from './EmojiPicker.vue'

enableAutoUnmount(afterEach)

test('moves the single keyboard tab stop along rows and restores it while browsing results', async () => {
  const brix = mount(EmojiPicker, { attachTo: document.body, props: { value: '' } })
  expect(document.activeElement).toBe(brix.get('[type=search]').element)
  const searchEnter = new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true })
  brix.get('[type=search]').element.dispatchEvent(searchEnter)
  expect(searchEnter.defaultPrevented).toBe(true)
  const buttons = () => brix.findAll('[data-emoji]')
  expect(buttons()).toHaveLength(72)
  expect(brix.findAll('[data-emoji][tabindex="0"]')).toHaveLength(1)

  async function press(source, key, destination) {
    await buttons()[source].trigger('keydown', { key })
    expect(document.activeElement).toBe(buttons()[destination].element)
    expect(buttons()[destination].attributes('tabindex')).toBe('0')
  }

  buttons()[0].element.focus()
  await press(0, 'ArrowLeft', 0)
  await press(0, 'ArrowRight', 1)
  await press(1, 'ArrowDown', 7)
  await press(7, 'ArrowUp', 1)
  await press(1, 'ArrowLeft', 0)
  await press(0, 'End', 71)
  await press(71, 'ArrowRight', 71)
  await press(71, 'Home', 0)
  await press(0, 'Tab', 0)

  await brix.findAll('button').find((button) => button.text() === 'Weitere Emojis anzeigen').trigger('click')
  expect(buttons()).toHaveLength(144)
  expect(document.activeElement).toBe(buttons()[72].element)
  await brix.get('[type=search]').setValue('Haus')
  expect(brix.get('[data-emoji]').attributes('aria-label')).toBe('Haus')
  expect(brix.get('[data-emoji]').attributes('tabindex')).toBe('0')

  await brix.get('select').setValue('0')
  expect(brix.get('[role=status]').text()).toBe('Keine Emojis gefunden.')
  await brix.get('select').setValue('5')
  expect(brix.get('[data-emoji]').text()).toBe('🏠')
  await brix.get('[data-emoji]').trigger('click')
  expect(brix.emitted('select')).toEqual([['🏠']])
  await brix.get('[type=search]').trigger('keydown', { key: 'Escape' })
  await brix.findAll('button').find((button) => button.text() === 'Auswahl schließen').trigger('click')
  expect(brix.emitted('close')).toHaveLength(2)
})

test('offers all variants of a multi-person emoji and returns focus to their base', async () => {
  const brix = mount(EmojiPicker, { attachTo: document.body, props: { value: '🫱🏻‍🫲🏼' } })
  await brix.get('[type=search]').setValue('Handschlag')
  const handshake = brix.get('[data-emoji][aria-label="Handschlag, Hauttöne verfügbar"]')
  await handshake.trigger('click')
  expect(brix.findAll('[data-emoji-tone]')).toHaveLength(26)
  expect(document.activeElement).toBe(brix.get('[data-emoji-tone]').element)
  expect(brix.get('[data-emoji-tone][aria-pressed=true]').text()).toBe('🫱🏻‍🫲🏼')
  await brix.get('[data-emoji-tone][aria-pressed=true]').trigger('click')
  expect(brix.emitted('select')).toEqual([['🫱🏻‍🫲🏼']])
  await brix.findAll('button').find((button) => button.text() === 'Zurück zu Emojis').trigger('click')
  expect(brix.find('[data-emoji-tone]').exists()).toBe(false)
  expect(document.activeElement).toBe(handshake.element)
})

test('includes new Unicode 17 emoji and German categories beyond the old symbol list', async () => {
  const brix = mount(EmojiPicker, { props: { value: '🫪' } })
  expect(brix.findAll('option').map((option) => option.text())).toContain('Flaggen')
  await brix.get('[type=search]').setValue('verzerrtes Gesicht')
  expect(brix.get('[data-emoji][aria-pressed=true]').text()).toBe('🫪')
})

test('searches and labels emoji in the selected language', async () => {
  const { applyLanguage } = await import('./i18n.js')
  applyLanguage('en')
  try {
    const picker = mount(EmojiPicker, { props: { value: '' } })
    expect(picker.get('[name=emoji-search]').element.labels[0].textContent).toContain('Search emoji')
    await picker.get('[name=emoji-search]').setValue('house')
    expect(picker.get('[data-emoji]').attributes('aria-label')).toBe('house')
    expect(picker.get('[data-emoji]').text()).toBe('🏠')
    expect(picker.get('[role=status]').text()).toMatch(/emoji found\./)
  } finally {
    applyLanguage('de')
  }
})
