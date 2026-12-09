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
  expect(brix.get('a').attributes()).toMatchObject({
    href: 'https://github.com/wombrix', target: '_blank', rel: 'noopener noreferrer',
  })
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
  expect(brix.get('[name=link-title]').element.value).toBe('')
  expect(brix.get('[name=link-url]').element.value).toBe('')
  expect(brix.get('select').element.value).toBe('')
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

test('keeps links visible beside the editor and offers labeled icon actions only while editing', async () => {
  const brix = mount(LinkCollection, {
    props: { config: { title: 'Links', links: [{ title: 'Start', url: 'https://example.org/', icon: '' }] } },
    slots: { settings: '<button>Kacheleinstellungen</button>' },
  })
  expect(brix.find('form').exists()).toBe(false)
  expect(brix.get('.brix-editor').text()).toBe('Kacheleinstellungen')
  expect(brix.get('a').text()).toBe('Start')
  await brix.setProps({ editing: true })
  const editor = brix.get('.brix-editor')
  expect(editor.get('button[aria-label="Sammlung speichern"]').attributes('type')).toBe('submit')
  expect(editor.get('button[aria-label="Link hinzufügen"]').attributes('type')).toBe('button')
  expect(editor.get('button[aria-label="Link entfernen"]').attributes('type')).toBe('button')
  expect(editor.text()).toContain('Kacheleinstellungen')
  expect(editor.find('a').exists()).toBe(false)
  expect(brix.get('.brix-content a').text()).toBe('Start')
})

test('renders a built-in SVG symbol and preserves a legacy text symbol', async () => {
  const config = {
    title: 'Links',
    links: [
      { title: 'Handbuch', url: 'https://example.org/', icon: 'icon:folder' },
      { title: 'Privat', url: 'https://example.net/', icon: '⌘' },
      { title: 'Start', url: 'https://example.com/', icon: 'icon:link' },
      { title: 'Favoriten', url: 'https://example.com/favorites', icon: 'icon:star' },
      { title: 'Bücher', url: 'https://example.com/books', icon: 'icon:book' },
      { title: 'Termine', url: 'https://example.com/events', icon: 'icon:calendar' },
      { title: 'Post', url: 'https://example.com/mail', icon: 'icon:mail' },
      { title: 'Zuhause', url: 'https://example.com/home', icon: 'icon:home' },
      { title: 'Web', url: 'https://example.com/web', icon: 'icon:globe' },
    ],
  }
  const brix = mount(LinkCollection, { props: { editing: true, config } })
  const paths = brix.findAll('a svg[aria-hidden="true"] path').map((path) => path.attributes('d'))
  expect(paths).toHaveLength(8)
  expect(paths.every(Boolean)).toBe(true)
  expect(new Set(paths).size).toBe(8)
  expect(brix.findAll('a')[0].text()).toBe('Handbuch')
  expect(brix.findAll('a')[1].text()).toBe('⌘ Privat')
  expect(brix.get('select').element.value).toBe('icon:folder')
  expect(brix.get('select > option').text()).toBe('Kein Symbol')
  const options = (label) => brix.get(`optgroup[label="${label}"]`).findAll('option')
    .map((option) => [option.element.value, option.text()])
  expect(options('Icons')).toEqual([
    ['icon:link', 'Link'],
    ['icon:folder', 'Ordner'],
    ['icon:star', 'Stern'],
    ['icon:book', 'Buch'],
    ['icon:calendar', 'Kalender'],
    ['icon:mail', 'Brief'],
    ['icon:home', 'Haus'],
    ['icon:globe', 'Globus'],
  ])
  expect(options('Emojis')).toEqual([
    ['🔗', '🔗 Link'],
    ['📁', '📁 Ordner'],
    ['⭐', '⭐ Stern'],
    ['📌', '📌 Stecknadel'],
    ['📅', '📅 Kalender'],
    ['📚', '📚 Bücher'],
    ['✉️', '✉️ Brief'],
    ['🏠', '🏠 Haus'],
    ['🌐', '🌐 Globus'],
  ])
  expect(brix.findAll('select')[1].element.value).toBe('⌘')
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0]).toEqual(config)
})

test('updates the chosen symbol without using a free-text field', async () => {
  const brix = mount(LinkCollection, { props: { editing: true, config: { title: 'Links', links: [] } } })
  await brix.get('[data-add-link]').trigger('click')
  await brix.get('[name=link-title]').setValue('Reise')
  await brix.get('[name=link-url]').setValue('https://example.org/')
  await brix.get('select').setValue('icon:star')
  expect(brix.findAll('fieldset input').map((field) => field.attributes('name'))).toEqual(['link-title', 'link-url'])
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0].links[0].icon).toBe('icon:star')
})

test('renders only the link collection when the Workspace offers no settings', () => {
  const brix = mount(LinkCollection, { props: { config: { title: 'Links', links: [] } } })
  expect(brix.find('.brix-editor').exists()).toBe(false)
  expect(brix.get('h2').text()).toBe('Links')
})
