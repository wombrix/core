import { mount } from '@vue/test-utils'
import { expect, test, vi } from 'vitest'
import SettingsCard from './SettingsCard.vue'
import SettingsActions from './SettingsActions.vue'
import FileUpload from './FileUpload.vue'
import WorkspaceTransfer from './WorkspaceTransfer.vue'
import WorkspaceColors from './WorkspaceColors.vue'

test('names each section without leaking internal props to its host', () => {
  const card = mount(SettingsCard, { props: { icon: 'palette', title: 'Design' } })
  expect(card.get('h2').text()).toBe('Design')
  expect(card.attributes('aria-label')).toBe('Design')
  expect(card.attributes('icon')).toBeUndefined()
  expect(card.attributes('title')).toBeUndefined()
})

test.each([
  [FileUpload, 'select', {}],
  [WorkspaceTransfer, 'import', { title: 'Team' }],
  [WorkspaceColors, 'dirty', { design: 'compact', settings: {} }],
  [SettingsActions, 'discard', {}],
])('keeps component actions separate from bubbling DOM events in %s', async (component, event, props) => {
  const listener = vi.fn()
  const key = 'on' + event[0].toUpperCase() + event.slice(1)
  const view = mount(component, { props: { ...props, [key]: listener } })
  view.element.lastElementChild.dispatchEvent(new Event(event, { bubbles: true }))
  expect(listener).not.toHaveBeenCalled()
})
