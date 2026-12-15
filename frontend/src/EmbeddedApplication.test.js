import { flushPromises, mount } from '@vue/test-utils'
import { expect, test, vi } from 'vitest'
import EmbeddedApplication from './EmbeddedApplication.vue'

const config = {
  title: 'Dateien', url: 'https://files.example/docs', origin: 'https://files.example',
}

test('loads an approved application through the local frame endpoint', () => {
  const brix = mount(EmbeddedApplication, {
    props: { config: { ...config, frameStatus: 'allowed', frameUrl: '/api/frame?id=a' } },
  })
  expect(brix.get('iframe').attributes('src')).toBe('/api/frame?id=a')
  expect(brix.get('iframe').attributes('referrerpolicy')).toBe('no-referrer')
  expect(brix.get('a').attributes('href')).toBe(config.url)
})

test('shows a normalized origin while editing and accepts only HTTPS targets without credentials', async () => {
  const brix = mount(EmbeddedApplication, { props: { editing: true, config } })
  expect(brix.get('.frame-origin').text()).toContain('https://files.example')
  let draft = brix.get('[type=url]')
  for (const invalid of ['http://files.example', 'xhttps://files.example', 'https://person@files.example/', 'https://', 'https://[bad]', 'https://files.example\\docs']) {
    await draft.setValue(invalid)
    expect(draft.attributes('aria-invalid')).toBe('true')
    await brix.get('form').trigger('submit')
    expect(brix.emitted('change')).toBeUndefined()
  }
  await draft.setValue('https://UPPER.example:443/a')
  expect(brix.get('.frame-origin').text()).toContain('https://upper.example')
  expect(brix.get('.frame-origin').text()).not.toContain(':443')
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[0][0]).toEqual({ title: 'Dateien', url: 'https://UPPER.example:443/a' })
  await brix.get('input[required]').setValue('Portal')
  await draft.setValue('')
  expect(brix.find('.frame-origin').exists()).toBe(false)
  await brix.get('form').trigger('submit')
  expect(brix.emitted('change')[1][0]).toEqual({ title: 'Portal', url: '' })
})

test('requires a decision for an undecided target and remembers one load only in the open view', async () => {
  const request = vi.fn().mockResolvedValue({ frameUrl: '/api/frame?id=a&once=grant' })
  const props = { config: { ...config, frameStatus: 'pending' }, changePermission: request }
  const brix = mount(EmbeddedApplication, { props })
  expect(brix.find('iframe, a, img, link').exists()).toBe(false)
  expect(brix.get('[role=status]').text()).toContain('https://files.example')
  await brix.get('[data-frame-action=once]').trigger('click')
  await flushPromises()
  expect(request).toHaveBeenCalledWith('once', config.origin)
  expect(brix.get('iframe').attributes('src')).toBe('/api/frame?id=a&once=grant')
  const previousFrame = brix.get('iframe').element
  await brix.setProps({ config: { ...props.config, url: 'https://files.example/new' } })
  expect(brix.get('iframe').attributes('src')).toBe('/api/frame?id=a&once=grant')
  expect(brix.get('iframe').element).not.toBe(previousFrame)
  await brix.setProps({ config: { ...props.config, frameStatus: 'blocked' } })
  expect(brix.find('iframe, a').exists()).toBe(false)
  expect(brix.get('[role=status]').text()).toContain('Instanzrichtlinie')
  await brix.setProps({ config: props.config })
  expect(brix.get('iframe').attributes('src')).toBe('/api/frame?id=a&once=grant')
  await brix.setProps({ config: { ...props.config, origin: 'https://other.example', url: 'https://other.example/' } })
  expect(brix.find('iframe').exists()).toBe(false)
  expect(brix.get('[role=status]').text()).toContain('https://other.example')
  expect(mount(EmbeddedApplication, { props }).find('iframe').exists()).toBe(false)
})

test('lets viewers explicitly save or revoke permission and shows a hard instance block separately', async () => {
  const request = vi.fn().mockResolvedValue(null)
  const brix = mount(EmbeddedApplication, {
    props: { config: { ...config, frameStatus: 'pending' }, changePermission: request },
  })
  await brix.get('[data-frame-action=always]').trigger('click')
  expect(request).toHaveBeenLastCalledWith('always', config.origin)
  expect(brix.find('iframe').exists()).toBe(false)
  await brix.setProps({ config: { ...config, frameStatus: 'allowed', frameUrl: '/api/frame?id=a' } })
  await brix.get('[data-frame-action=revoke]').trigger('click')
  expect(request).toHaveBeenLastCalledWith('revoke', config.origin)
  await brix.setProps({ config: { ...config, frameStatus: 'blocked' } })
  expect(brix.get('[role=status]').text()).toContain('Instanzrichtlinie')
  expect(brix.find('iframe, a, button').exists()).toBe(false)
  await brix.setProps({ config: { ...config, frameStatus: 'blocked', frameApproved: true } })
  await brix.get('[data-frame-action=revoke]').trigger('click')
  expect(request).toHaveBeenLastCalledWith('revoke', config.origin)
  expect(brix.find('iframe, a, [data-frame-action=once], [data-frame-action=always]').exists()).toBe(false)
})

test('does not render a frame for an empty or untrusted legacy config', async () => {
  const brix = mount(EmbeddedApplication, { props: { config: { title: 'App', url: '', frameStatus: 'empty' } } })
  expect(brix.find('iframe').exists()).toBe(false)
  expect(brix.get('[role=status]').text()).toContain('Keine')
  await brix.setProps({ config })
  expect(brix.find('iframe, a').exists()).toBe(false)
})
