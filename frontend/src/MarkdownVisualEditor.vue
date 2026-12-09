<script>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { formatCommands, linkCommand, mountMarkdownEditor } from './markdownEditor.js'
import 'prosemirror-view/style/prosemirror.css'

const tools = {
  paragraph: 'Absatz',
  heading1: 'Überschrift 1',
  heading2: 'Überschrift 2',
  bold: 'Fett',
  italic: 'Kursiv',
  bullets: 'Aufzählung',
  numbering: 'Nummerierung',
  inlineCode: 'Inline-Code',
  codeBlock: 'Codeblock',
}

export default {
  props: { document: { type: Object, required: true } },
  emits: ['update'],
  setup(props, { emit }) {
    const host = ref(null)
    const href = ref('')
    const linkError = ref('')
    let editor

    onMounted(() => {
      editor = mountMarkdownEditor(host.value, props.document, (content) => emit('update', content))
    })
    onBeforeUnmount(() => editor.destroy())

    function format(command) {
      command(editor.state, editor.dispatch, editor)
      editor.focus()
    }

    function link() {
      const command = linkCommand(href.value)
      if (!command) {
        linkError.value = 'Gib eine gültige Linkadresse ein.'
        return
      }
      linkError.value = ''
      href.value = ''
      format(command)
    }

    return { format, formatCommands, host, href, link, linkError, tools }
  },
}
</script>

<template>
  <div role="group" aria-label="Text formatieren">
    <button v-for="(label, tool) in tools" :key="tool" type="button" @mousedown.prevent @click="format(formatCommands[tool])">{{ label }}</button>
    <label>Linkadresse <input v-model="href" @keydown.enter.prevent="link"></label>
    <button type="button" @mousedown.prevent @click="link">Link einfügen</button>
    <span v-if="linkError" role="alert">{{ linkError }}</span>
  </div>
  <div ref="host" class="markdown-editor"></div>
</template>

<style scoped>
.markdown-editor {
  border: 1px solid currentColor;
  padding: 0.5rem;
}

.markdown-editor :deep(.ProseMirror) {
  min-height: 7rem;
}

.markdown-editor :deep(code) {
  background: #e8ebee;
  color: #17212b;
}

.markdown-editor :deep(pre) {
  overflow: auto;
}
</style>
