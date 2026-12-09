import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import WorkspaceColors from './WorkspaceColors.vue'
import { themeStyles } from './workspaceTheme.js'

test('previews, saves and resets personal colors', async () => {
  const form = mount(WorkspaceColors, { props: { theme: { tileText: '#112233' } } })
  expect(form.findAll('label').map((field) => field.text())).toEqual([
    'Workspace-Hintergrund', 'Kachelhintergrund', 'Kacheltext',
  ])
  expect(form.get('[name=tileText]').element.value).toBe('#112233')
  expect(form.get('[name=background]').element.value).toBe('#ffffff')
  await form.get('[name=background]').setValue('#003366')
  await form.get('[name=tileBackground]').setValue('#eeeeee')
  await form.setProps({ theme: { tileText: '#112233' } })
  expect(form.get('[name=tileBackground]').element.value).toBe('#eeeeee')
  expect(form.get('.theme-preview').element.style.getPropertyValue('--workspace-background')).toBe('#003366')
  await form.trigger('submit')
  expect(form.emitted('change')[0][0]).toEqual({
    background: '#003366', tileBackground: '#eeeeee', tileText: '#112233',
  })
  await form.get('button[type=button]').trigger('click')
  expect(form.emitted('change')[1][0]).toEqual({})
  expect(form.get('[name=tileText]').element.value).toBe('#202124')
  await form.setProps({ theme: { tileText: '#003366' } })
  expect(form.get('[name=tileText]').element.value).toBe('#003366')
  expect(themeStyles()['--brix-background']).toBe('#ffffff')
})
