import { ref } from 'vue'
import de from './messages.de.json'
import en from './messages.en.json'

export const languageOptions = Object.freeze({ de: 'language.de', en: 'language.en' })
export const catalogs = Object.freeze({ de, en })
const directions = { de: 'ltr', en: 'ltr' }

function supportedLanguage(value) {
  return Object.hasOwn(catalogs, value) ? value : 'de'
}

export const language = ref(supportedLanguage(document.documentElement.lang))

export function t(key, params = {}) {
  const entry = catalogs[language.value][key]
  if (entry === undefined) throw new Error(`Missing translation for ${language.value}: ${key}`)
  const text = typeof entry === 'string' ? entry : entry[new Intl.PluralRules(language.value).select(params.count)]
  return text.replace(/\{(\w+)\}/g, (_, name) => params[name])
}

export function applyLanguage(value) {
  const locale = supportedLanguage(value)
  language.value = locale
  document.documentElement.lang = locale
  document.documentElement.dir = directions[locale]
  const logout = document.querySelector('form[action="/logout"] button')
  if (logout) {
    logout.setAttribute('aria-label', t('auth.logout'))
    logout.title = t('auth.logout')
  }
}

export function localizeValidity(event) {
  const field = event.target
  const { valueMissing, typeMismatch } = field.validity
  const key = valueMissing ? 'validation.required' : typeMismatch ? 'validation.address' : 'validation.entry'
  field.setCustomValidity(t(key))
}

export function clearValidity(event) {
  event.target.setCustomValidity?.('')
}
