import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import { nextTick } from 'vue'
import MarkdownBrix from './MarkdownBrix.vue'

test('renders Markdown, treats HTML as text and rejects script links', async () => {
  const brix = mount(MarkdownBrix, {
    props: { editing: false, config: { title: 'Notizen', content: '**Projekt**\n\n<script>alert(1)</script>\n\n[unsicher](javascript:alert(1))' } },
  })
  expect(brix.get('h2').text()).toBe('Notizen')
  expect(brix.get('strong').text()).toBe('Projekt')
  expect(brix.text()).toContain('<script>alert(1)</script>')
  expect(brix.find('script').exists()).toBe(false)
  expect(brix.find('a').exists()).toBe(false)
  expect(brix.find('.markdown-toolbar').exists()).toBe(false)
  await brix.setProps({ editing: true })
  expect(brix.get('h2').text()).toBe('Notizen')
  await brix.get('form input').setValue('Protokoll')
  await brix.get('textarea').setValue('Neue Notiz')
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0]).toEqual({ title: 'Protokoll', content: 'Neue Notiz' })
})

test('starts visually, keeps the exact source across mode changes, and saves Markdown', async () => {
  const brix = mount(MarkdownBrix, {
    props: { editing: true, config: { title: 'Notizen', content: '**Projekt**\n' } },
  })
  await nextTick()
  const activeEditor = brix.get('[role="textbox"][aria-label="Visueller Markdown-Editor"][aria-multiline="true"]').element
  expect(activeEditor.querySelector('strong').textContent).toBe('Projekt')
  await brix.get('[data-mode="visual"]').trigger('click')
  expect(brix.get('[contenteditable]').element).toBe(activeEditor)
  expect(brix.get('[data-mode="visual"]').attributes('aria-pressed')).toBe('true')
  const writing = brix.get('.markdown-writing').element
  const save = brix.get('.markdown-save').element
  await brix.get('[data-mode="source"]').trigger('click')
  expect(brix.get('[data-mode="source"]').attributes('aria-pressed')).toBe('true')
  expect(brix.get('.markdown-writing').element).toBe(writing)
  expect(brix.get('.markdown-save').element).toBe(save)
  expect(brix.get('.markdown-toolbar').attributes('inert')).toBeDefined()
  expect(activeEditor.parentElement).toBeNull()
  expect(brix.find('[role="status"]').exists()).toBe(false)
  expect(brix.get('textarea[aria-label="Markdown-Quelltext"]').element.value).toBe('**Projekt**\n')
  await brix.get('textarea').setValue('# Bericht\n\n- Eins\n- Zwei')
  await brix.get('[data-mode="visual"]').trigger('click')
  expect(brix.get('[contenteditable] h1').text()).toBe('Bericht')
  expect(brix.findAll('[contenteditable] li').map((item) => item.text())).toEqual(['Eins', 'Zwei'])
  expect(brix.emitted('change')).toBeUndefined()
  expect(brix.get('.markdown-writing').element).toBe(writing)
  expect(brix.get('.markdown-save').element).toBe(save)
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
  expect(brix.find('input:not([required])').exists()).toBe(false)
  const linkControl = brix.get('button[aria-label="Link einfügen"]')
  await linkControl.trigger('mousedown')
  await linkControl.trigger('click')
  expect(linkControl.attributes('aria-expanded')).toBe('true')
  await brix.get('[role="dialog"] input').trigger('keydown.esc')
  expect(brix.find('[role="dialog"]').exists()).toBe(false)
  await linkControl.trigger('click')
  await brix.get('[role="dialog"] button:last-of-type').trigger('click')
  expect(brix.find('[role="dialog"]').exists()).toBe(false)
  await linkControl.trigger('click')
  const linkAddress = brix.get('input:not([required])')
  expect(linkAddress.element.value).toBe('')
  expect(brix.find('[role="alert"]').exists()).toBe(false)
  await linkAddress.setValue('javascript:alert(1)')
  await brix.get('button[aria-label="Link übernehmen"]').trigger('click')
  expect(brix.get('[role="alert"]').text()).toContain('gültige Linkadresse')
  expect(brix.find('[contenteditable] a').exists()).toBe(false)
  expect(brix.emitted('dirty')).toBeUndefined()
  await linkAddress.setValue('https://example.test/')
  await linkAddress.trigger('keydown.enter')
  expect(brix.find('[role="alert"]').exists()).toBe(false)
  expect(linkControl.attributes('aria-expanded')).toBe('false')
  expect(brix.find('input:not([required])').exists()).toBe(false)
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
  await nextTick()
  const heading = brix.get('select[aria-label="Blockformat"]')
  expect(heading.element.value).toBe('paragraph')
  await heading.setValue('heading2')
  expect(heading.element.value).toBe('heading2')
  expect(brix.get('[contenteditable] h2').text()).toBe('Abschnitt')
  const codeBlock = brix.get('button[aria-label="Codeblock"]')
  await codeBlock.trigger('click')
  expect(codeBlock.attributes('aria-pressed')).toBe('true')
  expect(heading.element.value).toBe('')
  await heading.setValue('heading2')
  await brix.get('[data-mode="source"]').trigger('click')
  expect(brix.get('textarea').element.value).toBe('## Abschnitt')
})

test('labels the icons and reflects formatting at the visual cursor', async () => {
  const brix = mount(MarkdownBrix, {
    props: { editing: true, config: { title: 'Notizen', content: 'Abschnitt' } },
  })
  await nextTick()
  const buttons = brix.findAll('.markdown-toolbar .icon-button')
  expect(buttons.map((button) => button.attributes('aria-label'))).toEqual([
    'Fett', 'Kursiv', 'Aufzählung', 'Nummerierung', 'Inline-Code', 'Codeblock', 'Link einfügen',
  ])
  expect(buttons.map((button) => button.get('svg').attributes('aria-hidden'))).toEqual(Array(7).fill('true'))
  for (const button of buttons) expect(button.get('path').attributes('d')).toMatch(/^[Mm].+/)
  expect(brix.findAll('.markdown-tooltip').map((tooltip) => tooltip.text())).toEqual(['Blockformat', ...buttons.map((button) => button.attributes('aria-label'))])
  const [bold] = buttons
  expect(bold.attributes('aria-pressed')).toBe('false')
  await bold.trigger('mousedown')
  await bold.trigger('click')
  expect(bold.attributes('aria-pressed')).toBe('true')
  expect(brix.emitted('change')).toBeUndefined()
  await bold.trigger('click')
  expect(bold.attributes('aria-pressed')).toBe('false')
  brix.unmount()
})
