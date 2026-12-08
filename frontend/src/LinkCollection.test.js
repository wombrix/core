import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import LinkCollection from './LinkCollection.vue'

test('renders only web links and edits a collection without changing its input', async () => {
  const config = {
    title: 'Arbeit',
    links: [
      { title: 'GitHub', url: 'https://github.com/wombrix', icon: '🔗' },
      { title: 'Ungültig', url: 'javascript:alert(1)', icon: '' },
    ],
  }
  const brix = mount(LinkCollection, { props: { editing: true, config } })
  expect(brix.get('h2').text()).toBe('Arbeit')
  expect(brix.findAll('a')).toHaveLength(1)
  expect(brix.get('a').attributes('href')).toBe('https://github.com/wombrix')
  expect(brix.get('a').text()).toBe('🔗 GitHub')

  await brix.get('[name=collection-title]').setValue('Privat')
  await brix.findAll('[name=link-url]')[1].setValue('HTTPS://bücher.example')
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0]).toEqual({
    title: 'Privat',
    links: [config.links[0], { title: 'Ungültig', url: 'https://xn--bcher-kva.example/', icon: '' }],
  })
  expect(config.title).toBe('Arbeit')
})

test('adds and removes links and reports invalid URLs', async () => {
  const brix = mount(LinkCollection, { props: { editing: true, config: { title: 'Links', links: [] } } })
  await brix.get('[data-add-link]').trigger('click')
  await brix.get('[name=link-title]').setValue('Beispiel')
  await brix.get('[name=link-url]').setValue('invalid')
  await brix.get('form').trigger('submit')
  expect(brix.get('[role=alert]').text()).toContain('HTTP')
  expect(brix.emitted('change')).toBeUndefined()

  await brix.get('[name=link-url]').setValue('http://example.org')
  await brix.get('form select').setValue('⭐')
  await brix.get('form').trigger('submit')
  expect(brix.find('[role=alert]').exists()).toBe(false)
  expect(brix.emitted('change')[0][0].links).toEqual([{ title: 'Beispiel', url: 'http://example.org/', icon: '⭐' }])

  await brix.get('[data-remove-link]').trigger('click')
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[1][0].links).toEqual([])
})
