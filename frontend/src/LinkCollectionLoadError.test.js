import { mount } from '@vue/test-utils'
import { expect, test, vi } from 'vitest'
import LinkCollection from './LinkCollection.vue'

vi.mock('./EmojiPicker.vue', () => { throw new Error('Emoji chunk unavailable') })

test('explains how to recover when a newer deployment removes the lazy emoji chunk', async () => {
  const errorHandler = vi.fn()
  const brix = mount(LinkCollection, {
    global: { config: { errorHandler } },
    props: { editing: true, config: { title: 'Links', links: [{ title: 'Start', url: 'https://example.org/', icon: '' }] } },
  })

  await brix.get('[data-symbol-open]').trigger('click')
  const error = await vi.waitFor(() => brix.get('[role=alert]'))
  expect(error.text()).toContain('Lade den Workspace neu')
  expect(errorHandler).toHaveBeenCalledOnce()
  brix.unmount()
})
