import { DOMParser } from 'prosemirror-model'
import { TextSelection } from 'prosemirror-state'
import { expect, test, vi } from 'vitest'
import { editorFormatting, formatCommands, linkCommand, markdown, mountMarkdownEditor, visualDocument } from './markdownEditor.js'

function edit(content, run) {
  const host = document.createElement('div')
  const changes = vi.fn()
  const editor = mountMarkdownEditor(host, visualDocument(content), changes, vi.fn())
  try {
    run({ editor, changes })
  } finally {
    editor.destroy()
  }
}

test.each([
  ['paragraph', '## Wort', 'Wort', '<p>Wort</p>'],
  ['heading1', 'Wort', '# Wort', '<h1>Wort</h1>'],
  ['heading2', 'Wort', '## Wort', '<h2>Wort</h2>'],
  ['bold', 'Wort', '**Wort**', '<strong>Wort</strong>'],
  ['italic', 'Wort', '*Wort*', '<em>Wort</em>'],
  ['bullets', 'Wort', '- Wort', '<ul>'],
  ['bullets', '- Wort', 'Wort', '<p>Wort</p>'],
  ['numbering', 'Wort', '1. Wort', '<ol>'],
  ['inlineCode', 'Wort', '`Wort`', '<code>Wort</code>'],
  ['codeBlock', 'Wort', '```\nWort\n```', '<pre><code>Wort\n</code></pre>'],
])('applies %s to %s and round-trips via the safe renderer', (tool, content, expected, html) => {
  edit(content, ({ editor, changes }) => {
    const from = content === '- Wort' ? 3 : 1
    editor.dispatch(editor.state.tr.setSelection(TextSelection.create(editor.state.doc, from, from + 4)))
    expect(changes).not.toHaveBeenCalled()
    expect(formatCommands[tool](editor.state, editor.dispatch)).toBe(true)
    expect(changes).toHaveBeenLastCalledWith(expected)
    expect(visualDocument(expected)).not.toBeNull()
    expect(markdown.render(expected)).toContain(html)
  })
})

test('adds the validated destination to a selection', () => {
  edit('Wort', ({ editor, changes }) => {
    editor.dispatch(editor.state.tr.setSelection(TextSelection.create(editor.state.doc, 1, 5)))
    linkCommand('  https://example.test/a b  ')(editor.state, editor.dispatch)
    expect(changes).toHaveBeenLastCalledWith('[Wort](https://example.test/a%20b)')
    expect(editor.dom.querySelector('a').textContent).toBe('Wort')
  })
})

test('blocks empty addresses, unsafe pasted links, and images', () => {
  expect(linkCommand(' ')).toBeNull()
  const source = document.createElement('div')
  source.innerHTML = '<p><a href="javascript:alert(1)">A</a> <a href="java&#9;script:alert(1)">B</a> <a href="https://example.test/" title="Sicher">C</a><img src="https://example.test/bild"></p>'
  edit('', ({ editor, changes }) => {
    const doc = DOMParser.fromSchema(editor.state.schema).parse(source)
    editor.dispatch(editor.state.tr.replaceWith(0, editor.state.doc.content.size, doc.content))
    expect(editor.dom.querySelectorAll('a')).toHaveLength(1)
    expect(editor.dom.querySelector('a').getAttribute('href')).toBe('https://example.test/')
    expect(editor.dom.querySelector('img')).toBeNull()
    expect(changes).toHaveBeenLastCalledWith('A B [C](https://example.test/ "Sicher")')
  })
})

test('creates compact lists without blank lines between selected paragraphs', () => {
  edit('Eins\n\nZwei', ({ editor, changes }) => {
    editor.dispatch(editor.state.tr.setSelection(TextSelection.create(editor.state.doc, 1, 11)))
    expect(formatCommands.bullets(editor.state, editor.dispatch)).toBe(true)
    expect(changes).toHaveBeenLastCalledWith('- Eins\n- Zwei')
  })
})

test('excludes rendered images and keeps unsupported syntax out of the visual model', () => {
  expect(markdown.render('![Bild](https://example.test/bild.png)')).not.toContain('<img')
  expect(visualDocument('~~Text~~')).toBeNull()
})

test('supports keyboard formatting, undo and redo', () => {
  edit('Wort', ({ editor, changes }) => {
    editor.dispatch(editor.state.tr.setSelection(TextSelection.create(editor.state.doc, 1, 5)))
    function shortcut(key, shiftKey = false) {
      const event = new KeyboardEvent('keydown', { key, ctrlKey: true, shiftKey, bubbles: true })
      editor.dom.dispatchEvent(event)
    }
    shortcut('b')
    expect(changes).toHaveBeenLastCalledWith('**Wort**')
    shortcut('z')
    expect(changes).toHaveBeenLastCalledWith('Wort')
    shortcut('z', true)
    expect(changes).toHaveBeenLastCalledWith('**Wort**')
    shortcut('i')
    expect(changes).toHaveBeenLastCalledWith('***Wort***')
  })
})

test('reads formatting from selected text and the innermost list', () => {
  edit('1. **Eins**\n   - *Zwei*', ({ editor, changes }) => {
    expect(editorFormatting(editor.state)).toMatchObject({ block: 'paragraph', bold: true, italic: false, numbering: true, bullets: false })
    const inner = 11
    editor.dispatch(editor.state.tr.setSelection(TextSelection.create(editor.state.doc, inner, inner + 4)))
    expect(editorFormatting(editor.state)).toMatchObject({ bold: false, italic: true, numbering: false, bullets: true })
    expect(changes).not.toHaveBeenCalled()
  })
})
