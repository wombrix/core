import { workspaceDesigns } from './workspaceDesigns.js'
import { afterEach, expect, test } from 'vitest'
import { applyLanguage, catalogs, language, t } from './i18n.js'

afterEach(() => {
  document.body.innerHTML = ''
  applyLanguage('de')
})

test('covers all application translation keys and placeholders in both languages', () => {
  const sources = import.meta.glob(['./*.vue', '../preview/*.vue', './markdownEditor.js', './i18n.js'], { eager: true, query: '?raw', import: 'default' })
  const designLabels = Object.values(workspaceDesigns).map(({ label }) => `'${label}'`)
  const usage = [...Object.values(sources), ...designLabels].join('\n')
  expect(Object.keys(catalogs.en).sort()).toEqual(Object.keys(catalogs.de).sort())
  for (const [key, german] of Object.entries(catalogs.de)) {
    expect(usage).toContain(`'${key}'`)
    const english = catalogs.en[key]
    const forms = typeof german === 'string' ? [[german, english]] : Object.keys(german).map((form) => [german[form], english[form]])
    for (const pair of forms) {
      expect(pair[1]).toBeTruthy()
      expect(pair[1].match(/\{\w+\}/g)?.sort()).toEqual(pair[0].match(/\{\w+\}/g)?.sort())
    }
  }
  for (const match of usage.matchAll(/\bt\('([^']+)'/g)) {
    expect(catalogs.de).toHaveProperty([match[1]])
    expect(catalogs.en).toHaveProperty([match[1]])
  }
})

test('switches document semantics, renders translated placeholders and applies plural rules', () => {
  document.body.innerHTML = '<form action="/logout"><button></button></form>'
  applyLanguage('en')
  expect(document.documentElement.lang).toBe('en')
  expect(document.documentElement.dir).toBe('ltr')
  const logout = document.querySelector('button')
  expect(logout.getAttribute('aria-label')).toBe('Log out')
  expect(logout.title).toBe('Log out')
  expect(t('transfer.confirm', { title: 'Mein Büro' })).toContain('“Mein Büro”')
  expect(t('emoji.resultCount', { count: 2 })).toBe('2 emoji found.')
  expect(() => t('nonexistent.key')).toThrow('Missing translation for en')
  applyLanguage('fr')
  expect(language.value).toBe('de')
  expect(t('emoji.resultCount', { count: 1 })).toBe('1 Emoji gefunden.')
  expect(t('emoji.resultCount', { count: 2 })).toBe('2 Emojis gefunden.')
})

test('translates native constraint failures and clears the error after editing', async () => {
  const { localizeValidity, clearValidity } = await import('./i18n.js')
  document.body.innerHTML = '<input required type="url"><input type="number" min="1" value="0"><div></div>'
  const url = document.querySelector('[type=url]')
  applyLanguage('en')
  localizeValidity({ target: url })
  expect(url.validationMessage).toBe('Fill in this field.')
  url.value = 'incomplete'
  localizeValidity({ target: url })
  expect(url.validationMessage).toBe('Enter a complete address.')
  const number = document.querySelector('[type=number]')
  localizeValidity({ target: number })
  expect(number.validationMessage).toBe('Check the entered value.')
  clearValidity({ target: document.querySelector('div') })
  url.value = 'https://work.example'
  clearValidity({ target: url })
  expect(url.validationMessage).toBe('')
})
