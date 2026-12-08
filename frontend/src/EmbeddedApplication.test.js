import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import EmbeddedApplication from './EmbeddedApplication.vue'

test('offers a direct link and constrains embedded application capabilities', async () => {
  const brix = mount(EmbeddedApplication, {
    props: { editing: true, config: { title: 'Dateien', url: 'https://files.example/' } },
  })
  expect(brix.get('iframe').attributes('src')).toBe('https://files.example/')
  expect(brix.get('iframe').attributes('sandbox')).toBe('allow-forms allow-scripts')
  expect(brix.get('iframe').attributes('referrerpolicy')).toBe('no-referrer')
  expect(brix.get('a').attributes('href')).toBe('https://files.example/')
  await brix.get('form input[required]').setValue('Dokumente')
  await brix.get('[type=url]').setValue('https://other.example/')
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0]).toEqual({ title: 'Dokumente', url: 'https://other.example/' })
})

test('starts with an unconfigured frame', () => {
  const brix = mount(EmbeddedApplication, { props: { config: { title: 'App', url: '', revoked: true } } })
  expect(brix.find('iframe').exists()).toBe(false)
  expect(brix.get('[role=status]').text()).toContain('nicht mehr freigegeben')
})
