import { mount } from '@vue/test-utils'
import { expect, test, vi } from 'vitest'
import WorkspaceColors from './WorkspaceColors.vue'
import { themeStyles } from './workspaceTheme.js'

test('previews only draft overrides and resets to the selected template', async () => {
  const save = vi.fn().mockResolvedValue(true)
  const form = mount(WorkspaceColors, { props: { settings: { theme: { tileText: '#112233' } }, design: 'compact', save } })
  const background = form.get('[name=background]')
  expect(form.get('[name=tileText]').element.value).toBe('#112233')
  expect(background.element.value).toBe('#f5f7fb')
  await background.setValue('#003366')
  expect(form.get('.theme-preview').element.style.getPropertyValue('--workspace-background')).toBe('#003366')
  await background.setValue('#f5f7fb')
  expect(form.get('[type=submit]').element.disabled).toBe(true)
  await background.setValue('#003366')
  await form.get('[name=tileText]').setValue('#182433')
  await form.get('[value=wombrix]').setValue()
  expect(form.get('[name=tileBackground]').element.value).toBe('#fffcf6')
  expect(save).not.toHaveBeenCalled()
  await form.trigger('submit')
  expect(save).toHaveBeenCalledWith({ design: 'wombrix', theme: { background: '#003366', tileText: '#182433' } })
  await form.get('[data-icon=restore]').trigger('click')
  expect(form.get('[name=tileText]').element.value).toBe('#173a39')
  await form.get('[data-icon=cancel]').trigger('click')
  expect(form.get('[name=tileText]').element.value).toBe('#112233')
  expect(background.element.value).toBe('#f5f7fb')
  expect(form.emitted('dirty').at(-1)).toEqual([false])
  expect(themeStyles()).toEqual({
    '--workspace-background': '#ffffff', '--brix-background': '#ffffff', '--brix-text': '#202124',
  })
})

test('refreshes saved previews independently and discards a pending image removal', async () => {
  const image = 'data:image/png;base64,abc'
  const form = mount(WorkspaceColors, { props: {
    settings: { backgroundImage: image }, design: 'compact', save: vi.fn(),
  } })
  expect(form.get('[role=status]').text()).toBe('')
  expect(form.get('img').attributes('src')).toBe(image)
  await form.get('[data-icon=remove]').trigger('click')
  expect(form.find('img').exists()).toBe(false)
  await form.get('[data-icon=cancel]').trigger('click')
  expect(form.get('img').attributes('src')).toBe(image)
  expect(form.get('[role=status]').text()).toBe('')
  await form.setProps({ design: 'wombrix' })
  expect(form.get('.theme-preview').attributes('data-design')).toBe('wombrix')
  await form.setProps({ settings: { backgroundImage: image, theme: { tileText: '#112233' } } })
  expect(form.get('[name=tileText]').element.value).toBe('#112233')
  expect(form.get('[type=submit]').element.disabled).toBe(true)
})
