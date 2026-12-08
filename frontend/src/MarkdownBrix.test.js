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
