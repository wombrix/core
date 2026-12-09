import { mount } from '@vue/test-utils'
import { expect, test, vi } from 'vitest'
import WorkspaceTransfer from './WorkspaceTransfer.vue'

test('names the target and requires an archive and explicit permission', async () => {
  const confirm = vi.fn().mockReturnValueOnce(false).mockReturnValueOnce(true)
  vi.stubGlobal('confirm', confirm)
  try {
    const transfer = mount(WorkspaceTransfer, { props: { title: 'Mein bisheriger Workspace' } })
    expect(transfer.get('a').attributes('href')).toBe('/api/workspace/export')
    expect(transfer.get('p strong').text()).toBe('Mein bisheriger Workspace')
    const form = transfer.get('form')
    await form.trigger('submit')
    expect(confirm).not.toHaveBeenCalled()
    const field = transfer.get('input')
    Object.defineProperty(field.element, 'files', { configurable: true, value: [] })
    await field.trigger('change')
    expect(transfer.get('button').element.disabled).toBe(true)
    const archive = new File(['ZIP'], 'workspace.zip')
    Object.defineProperty(field.element, 'files', { value: [archive] })
    await field.trigger('change')
    expect(transfer.get('button').element.disabled).toBe(false)
    await form.trigger('submit')
    expect(confirm).toHaveBeenLastCalledWith('Workspace „Mein bisheriger Workspace“ ersetzen? Sein bisheriger Inhalt wird vollständig überschrieben.')
    expect(transfer.emitted('import')).toBeUndefined()
    await form.trigger('submit')
    expect(transfer.emitted('import')).toEqual([[archive]])
  } finally {
    vi.unstubAllGlobals()
  }
})
