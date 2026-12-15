import { mount } from '@vue/test-utils'
import { afterEach, expect, test, vi } from 'vitest'
import WorkspaceImage from './WorkspaceImage.vue'

afterEach(() => vi.unstubAllGlobals())

function choose(input, files) {
  Object.defineProperty(input.element, 'files', { configurable: true, value: files })
  return input.trigger('change')
}

test('replaces an image and clears it independently', async () => {
  const view = mount(WorkspaceImage, { props: { image: 'data:image/png;base64,abc', label: 'Test' } })
  let reader
  vi.stubGlobal('FileReader', class {
    readAsDataURL(file) {
      reader = this
      this.file = file
    }
  })
  const input = view.get('input')
  expect(view.get('fieldset').element.disabled).toBe(false)
  expect(input.attributes('accept')).toBe('image/png,image/jpeg,image/webp')
  await choose(input, [])
  expect(view.emitted('change')).toBeUndefined()
  await choose(input, [new File(['test'], 'invalid.svg', { type: 'image/svg+xml' })])
  expect(view.get('[role=alert]').text()).toContain('PNG')
  await choose(input, [new File([new Uint8Array(2 * 1024 * 1024 + 1)], 'big.png', { type: 'image/png' })])
  expect(view.get('[role=alert]').text()).toContain('2 MiB')

  const file = new File([new Uint8Array(2 * 1024 * 1024)], 'new.png', { type: 'image/png' })
  await choose(input, [file])
  const pending = reader
  await view.get('.file-drop').trigger('drop', { dataTransfer: { files: [file] } })
  expect(reader).toBe(pending)
  expect(reader.file).toBe(file)
  expect(view.get('fieldset').element.disabled).toBe(true)
  reader.onerror()
  await view.vm.$nextTick()
  expect(view.get('fieldset').element.disabled).toBe(false)
  expect(view.get('[role=alert]').text()).toContain('gelesen')

  await choose(input, [file])
  vi.stubGlobal('createImageBitmap', vi.fn()
    .mockRejectedValueOnce(new Error('Invalid image'))
    .mockResolvedValueOnce({ close: vi.fn() }))
  reader.result = 'data:image/png;base64,def'
  await reader.onload()
  await view.vm.$nextTick()
  expect(view.emitted('change')).toBeUndefined()
  expect(view.get('[role=alert]').text()).toContain('dekodiert')

  await choose(input, [file])
  reader.result = 'data:image/png;base64,def'
  await reader.onload()
  await view.vm.$nextTick()
  expect(view.emitted('change')).toEqual([['data:image/png;base64,def']])
  expect(view.find('[role=alert]').exists()).toBe(false)
  expect(view.get('fieldset').element.disabled).toBe(false)
  await choose(input, [new File(['test'], 'invalid.svg', { type: 'image/svg+xml' })])
  expect(view.get('[role=alert]').text()).toContain('PNG')
  await view.get('button').trigger('click')
  expect(view.find('[role=alert]').exists()).toBe(false)
  expect(view.emitted('change').at(-1)).toEqual([null])
})
