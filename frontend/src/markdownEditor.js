import { t } from './i18n.js'
import MarkdownIt from 'markdown-it'
import { baseKeymap, setBlockType, toggleMark } from 'prosemirror-commands'
import { history, redo, undo } from 'prosemirror-history'
import { keymap } from 'prosemirror-keymap'
import { defaultMarkdownParser, defaultMarkdownSerializer, MarkdownParser } from 'prosemirror-markdown'
import { Schema } from 'prosemirror-model'
import { liftListItem, wrapInList } from 'prosemirror-schema-list'
import { EditorState } from 'prosemirror-state'
import { EditorView } from 'prosemirror-view'

export const markdown = new MarkdownIt().disable('image')

function safeLink(value) {
  const href = markdown.normalizeLink(value.trim().replace(/[\t\n\r]/g, ''))
  return href && markdown.validateLink(href) ? href : ''
}

const base = defaultMarkdownParser.schema.spec
const headingSpec = base.nodes.get('heading')
const bulletSpec = base.nodes.get('bullet_list')
const linkSpec = base.marks.get('link')
const schema = new Schema({
  nodes: base.nodes.remove('image')
    .update('heading', { ...headingSpec, content: 'text*' })
    .update('bullet_list', { ...bulletSpec, attrs: { ...bulletSpec.attrs, bullet: { default: '-' } } }),
  marks: base.marks.update('link', {
    ...linkSpec,
    parseDOM: [{
      tag: 'a[href]',
      getAttrs(element) {
        const href = safeLink(element.getAttribute('href'))
        return href ? { href, title: element.getAttribute('title') } : false
      },
    }],
  }),
})

const { image, bullet_list: bulletList, ...tokens } = defaultMarkdownParser.tokens
const parser = new MarkdownParser(schema, markdown, {
  ...tokens,
  bullet_list: {
    ...bulletList,
    getAttrs(token, stream, index) {
      return { ...bulletList.getAttrs(token, stream, index), bullet: token.markup }
    },
  },
})

export function visualDocument(source) {
  try {
    const doc = parser.parse(source)
    const canonical = defaultMarkdownSerializer.serialize(doc)
    return source === canonical || source === `${canonical}\n` ? doc : null
  } catch {
    // The rich-text model has no node for some tokens emitted by markdown-it.
    return null
  }
}

const { nodes, marks } = schema

function list(type) {
  return (state, dispatch) => wrapInList(type, { tight: true })(state, dispatch)
    || liftListItem(nodes.list_item)(state, dispatch)
}

const bold = toggleMark(marks.strong)
const italic = toggleMark(marks.em)

export const formatCommands = {
  paragraph: setBlockType(nodes.paragraph),
  heading1: setBlockType(nodes.heading, { level: 1 }),
  heading2: setBlockType(nodes.heading, { level: 2 }),
  bold,
  italic,
  bullets: list(nodes.bullet_list),
  numbering: list(nodes.ordered_list),
  inlineCode: toggleMark(marks.code),
  codeBlock: setBlockType(nodes.code_block),
}

export function linkCommand(value) {
  const href = safeLink(value)
  if (!href) return null
  return (state, dispatch) => {
    const { from, to, empty } = state.selection
    const mark = marks.link.create({ href })
    const transaction = empty
      ? state.tr.replaceSelectionWith(schema.text(href, [mark]), false)
      : state.tr.addMark(from, to, mark)
    dispatch(transaction)
  }
}

export function editorFormatting(state) {
  const { $from, from, to, empty } = state.selection
  const parent = $from.parent
  const activeMarks = state.storedMarks ?? $from.marks()
  const hasMark = (type) => empty ? Boolean(type.isInSet(activeMarks)) : state.doc.rangeHasMark(from, to, type)
  const ancestors = Array.from({ length: $from.depth }, (_, index) => $from.node(index + 1).type)
  const listType = ancestors.findLast((type) => type === nodes.bullet_list || type === nodes.ordered_list)
  const block = parent.type === nodes.heading ? `heading${parent.attrs.level}` : parent.type.name

  return {
    block,
    bold: hasMark(marks.strong),
    italic: hasMark(marks.em),
    bullets: listType === nodes.bullet_list,
    numbering: listType === nodes.ordered_list,
    inlineCode: hasMark(marks.code),
    codeBlock: parent.type === nodes.code_block,
    link: hasMark(marks.link),
  }
}

export function mountMarkdownEditor(target, doc, onChange, onState) {
  return new EditorView(target, {
    attributes: { role: 'textbox', 'aria-label': t('markdown.editor'), 'aria-multiline': 'true' },
    state: EditorState.create({
      doc,
      plugins: [history(), keymap({ 'Mod-b': bold, 'Mod-i': italic, 'Mod-z': undo, 'Mod-Shift-z': redo }), keymap(baseKeymap)],
    }),
    dispatchTransaction(transaction) {
      const state = this.state.apply(transaction)
      this.updateState(state)
      onState(state)
      if (transaction.docChanged) onChange(defaultMarkdownSerializer.serialize(state.doc))
    },
  })
}
