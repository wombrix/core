import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import UiIcon from './UiIcon.vue'

test('renders distinct, non-empty decorative paths for every editor action', () => {
  const actions = [
    'user', 'palette', 'exchange', 'upload', 'download', 'warning',
    'plus', 'save', 'cancel', 'left', 'right', 'settings', 'bold', 'italic',
    'bullets', 'numbering', 'inlineCode', 'codeBlock', 'link', 'edit', 'done',
    'up', 'down', 'maximize', 'restore', 'collapse', 'expand', 'remove',
  ]
  const paths = actions.map(icon => {
    const svg = mount(UiIcon, { props: { icon } })
    expect(svg.attributes('aria-hidden')).toBe('true')
    expect(svg.attributes('focusable')).toBe('false')
    const path = svg.get('path').attributes('d')
    expect(path).toMatch(/^[Mm]\d/)
    return path
  })
  expect(new Set(paths).size).toBe(actions.length)
})
