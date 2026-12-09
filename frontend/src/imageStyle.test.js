import { expect, test } from 'vitest'
import { imageStyle } from './imageStyle.js'

test('uses a stored image and resolves the fallback when removed', () => {
  expect(imageStyle(null)).toBe('none')
  expect(imageStyle('data:image/png;base64,YQ==')).toBe('url("data:image/png;base64,YQ==")')
})
