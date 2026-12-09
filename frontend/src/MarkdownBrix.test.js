import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import MarkdownBrix from './MarkdownBrix.vue'

test('renders Markdown, treats HTML as text and rejects script links', async () => {
  const brix = mount(MarkdownBrix, {
    props: { editing: true, config: { title: 'Notizen', content: '**Projekt**\n\n<script>alert(1)</script>\n\n[unsicher](javascript:alert(1))' } },
  })
  expect(brix.get('h2').text()).toBe('Notizen')
  expect(brix.get('strong').text()).toBe('Projekt')
  expect(brix.text()).toContain('<script>alert(1)</script>')
  expect(brix.find('script').exists()).toBe(false)
  expect(brix.find('a').exists()).toBe(false)
  await brix.get('form input').setValue('Protokoll')
  await brix.get('textarea').setValue('Neue Notiz')
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0]).toEqual({ title: 'Protokoll', content: 'Neue Notiz' })
})

test('starts visually, keeps the exact source across mode changes, and saves Markdown', async () => {
  const brix = mount(MarkdownBrix, {
    props: { editing: true, config: { title: 'Notizen', content: '**Projekt**\n' } },
  })
  const editor = brix.get('[role="textbox"][aria-label="Visueller Markdown-Editor"][aria-multiline="true"]')
  expect(editor.html()).toContain('<strong>Projekt</strong>')
  const toolbar = brix.get('[aria-label="Text formatieren"]')
  expect(toolbar.findAll('button').map((button) => button.text())).toEqual([
    'Absatz', 'Überschrift 1', 'Überschrift 2', 'Fett', 'Kursiv', 'Aufzählung', 'Nummerierung', 'Inline-Code', 'Codeblock', 'Link einfügen',
  ])
  await brix.get('[data-mode="source"]').trigger('click')
  expect(editor.element.parentElement).toBeNull()
  expect(brix.find('[role="status"]').exists()).toBe(false)
  expect(brix.get('textarea').element.value).toBe('**Projekt**\n')
  await brix.get('textarea').setValue('# Bericht\n\n- Eins\n- Zwei')
  await brix.get('[data-mode="visual"]').trigger('click')
  expect(brix.get('[contenteditable] h1').text()).toBe('Bericht')
  expect(brix.findAll('[contenteditable] li').map((item) => item.text())).toEqual(['Eins', 'Zwei'])
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0]).toEqual({ title: 'Notizen', content: '# Bericht\n\n- Eins\n- Zwei' })
})

test.each([
  '[Text][ref]\n\n[ref]: https://example.test',
  '| A | B |\n| --- | --- |\n| 1 | 2 |',
  '~~gestrichen~~',
  '![Bild](https://example.test/a.png)',
  '[unsicher](javascript:alert(1))',
])('preserves %s in source mode', async (content) => {
  const brix = mount(MarkdownBrix, {
    props: { editing: true, config: { title: 'Notizen', content: '' } },
  })
  await brix.get('[data-mode="source"]').trigger('click')
  await brix.get('textarea').setValue(content)
  await brix.get('[data-mode="visual"]').trigger('click')
  expect(brix.find('[contenteditable]').exists()).toBe(false)
  expect(brix.get('[role="status"]').text()).toContain('Quelltext')
  expect(brix.get('textarea').element.value).toBe(content)
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0].content).toBe(content)
})

test('adds a link visually, marks the draft dirty, and resets it on reopening', async () => {
  const brix = mount(MarkdownBrix, {
    props: { editing: false, config: { title: 'Notizen', content: '' } },
  })
  expect(brix.find('form').exists()).toBe(false)
  await brix.setProps({ editing: true })
  const linkAddress = brix.get('input:not([required])')
  expect(linkAddress.element.value).toBe('')
  expect(brix.find('[role="alert"]').exists()).toBe(false)
  await linkAddress.setValue('javascript:alert(1)')
  const addLink = brix.findAll('button').find((button) => button.text() === 'Link einfügen')
  await addLink.trigger('mousedown')
  await addLink.trigger('click')
  expect(brix.get('[role="alert"]').text()).toContain('gültige Linkadresse')
  expect(brix.find('[contenteditable] a').exists()).toBe(false)
  expect(brix.emitted('dirty')).toBeUndefined()
  await linkAddress.setValue('https://example.test/')
  await linkAddress.trigger('keydown.enter')
  expect(linkAddress.element.value).toBe('')
  expect(brix.find('[role="alert"]').exists()).toBe(false)
  expect(brix.get('[contenteditable] a').attributes('href')).toBe('https://example.test/')
  expect(brix.emitted('dirty')).toEqual([[true]])
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0].content).toBe('<https://example.test/>')
  await brix.setProps({ editing: false })
  expect(brix.find('[contenteditable]').exists()).toBe(false)
  await brix.setProps({ editing: true })
  expect(brix.get('[contenteditable]').text()).toBe('')
  expect(brix.emitted('dirty').at(-1)).toEqual([false])
  brix.unmount()
})

test('formats the current paragraph from the visual toolbar', async () => {
  const brix = mount(MarkdownBrix, {
    props: { editing: true, config: { title: 'Notizen', content: 'Abschnitt' } },
  })
  const heading = brix.findAll('button').find((button) => button.text() === 'Überschrift 2')
  await heading.trigger('mousedown')
  await heading.trigger('click')
  expect(brix.get('[contenteditable] h2').text()).toBe('Abschnitt')
  await brix.get('[data-mode="source"]').trigger('click')
  expect(brix.get('textarea').element.value).toBe('## Abschnitt')
})
