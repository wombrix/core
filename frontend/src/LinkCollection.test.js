import { mount } from '@vue/test-utils'
import { expect, test, vi } from 'vitest'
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
  expect(brix.get('[data-symbol-open]').text()).toBe('Symbol wählen')
  await brix.get('[name=link-title]').setValue('Beispiel')
  await brix.get('[name=link-url]').setValue('invalid')
  await brix.get('form').trigger('submit')
  expect(brix.get('[role=alert]').text()).toContain('HTTP')
  expect(brix.emitted('change')).toBeUndefined()

  await brix.get('[name=link-url]').setValue('http://example.org')
  await chooseEmoji(brix, 'Stern', 'weißer mittelgroßer Stern')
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
  expect(brix.findAll('[data-symbol-open]')[0].text()).toContain('Ordner')
  expect(brix.findAll('[data-symbol-open]')[1].text()).toContain('⌘')
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0]).toEqual(config)
})

async function chooseEmoji(brix, query, label, tone) {
  await brix.get('[data-symbol-open]').trigger('click')
  const search = await vi.waitFor(() => brix.get('input[name=emoji-search]'))
  await search.setValue(query)
  await brix.get(`[data-emoji][aria-label="${label}"]`).trigger('click')
  if (tone) await brix.get(`[data-emoji-tone][aria-label="${tone}"]`).trigger('click')
}

test('finds German names and saves or removes a complete emoji including its skin tone', async () => {
  const brix = mount(LinkCollection, { props: { editing: true, config: { title: 'Links', links: [] } } })
  await brix.get('[data-add-link]').trigger('click')
  await brix.get('[name=link-title]').setValue('Reise')
  await brix.get('[name=link-url]').setValue('https://example.org/')
  await chooseEmoji(brix, 'Haus', 'Haus')
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0].links[0].icon).toBe('🏠')
  await chooseEmoji(brix, 'Daumen hoch', 'Daumen hoch, Hauttöne verfügbar', 'Daumen hoch: mittlere Hautfarbe')
  await brix.get('form').trigger('submit')
  const saved = brix.emitted('change')[1][0]
  expect(saved.links[0].icon).toBe('👍🏽')
  await brix.setProps({ config: saved })
  expect(brix.get('a').text()).toBe('👍🏽 Reise')
  await brix.get('[data-symbol-clear]').trigger('click')
  await brix.get('form').trigger('submit')
  await brix.setProps({ config: brix.emitted('change')[2][0] })
  expect(brix.get('a').element.textContent).toBe('Reise')
  expect(brix.get('a').find('span, svg').exists()).toBe(false)
})

test('renders only the link collection when the Workspace offers no settings', () => {
  const brix = mount(LinkCollection, { props: { config: { title: 'Links', links: [] } } })
  expect(brix.find('.brix-editor').exists()).toBe(false)
  expect(brix.get('h2').text()).toBe('Links')
})

test('toggles the same picker closed and restores focus when the picker is dismissed', async () => {
  const brix = mount(LinkCollection, {
    attachTo: document.body,
    props: { editing: true, config: { title: 'Links', links: [{ title: 'Start', url: 'https://example.org/', icon: '' }] } },
  })
  const trigger = brix.get('[data-symbol-open]')
  await trigger.trigger('click')
  await vi.waitFor(() => brix.get('[name=emoji-search]'))
  expect(trigger.attributes('aria-expanded')).toBe('true')
  await trigger.trigger('click')
  expect(trigger.attributes('aria-expanded')).toBe('false')
  expect(brix.find('[name=emoji-search]').exists()).toBe(false)
  await trigger.trigger('click')
  const search = await vi.waitFor(() => brix.get('[name=emoji-search]'))
  await search.trigger('keydown', { key: 'Escape' })
  expect(document.activeElement).toBe(trigger.element)
  expect(trigger.attributes('aria-expanded')).toBe('false')
  brix.unmount()
})
