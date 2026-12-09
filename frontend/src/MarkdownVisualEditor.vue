<script>
import { ref, useId, watch } from 'vue'
import IconButton from './IconButton.vue'
import { editorFormatting, formatCommands, linkCommand, mountMarkdownEditor } from './markdownEditor.js'
import 'prosemirror-view/style/prosemirror.css'

const blockFormats = { paragraph: 'Absatz', heading1: 'Überschrift 1', heading2: 'Überschrift 2' }

const tools = {
  bold: 'Fett',
  italic: 'Kursiv',
  bullets: 'Aufzählung',
  numbering: 'Nummerierung',
  inlineCode: 'Inline-Code',
  codeBlock: 'Codeblock',
  link: 'Link einfügen',
}

export default {
  components: { IconButton },
  directives: { focus: { mounted: (element) => element.focus() } },
  props: { document: Object },
  emits: ['update'],
  setup(props, { emit }) {
    const host = ref(null)
    const formatting = ref({})
    const href = ref('')
    const linkError = ref('')
    const linkOpen = ref(false)
    const linkId = useId()
    let editor

    function closeLink() {
      linkOpen.value = false
      linkError.value = ''
      href.value = ''
    }

    watch(host, (target, _, onCleanup) => {
      if (!target) return
      const updateFormatting = (state) => { formatting.value = editorFormatting(state) }
      editor = mountMarkdownEditor(target, props.document, (content) => emit('update', content), updateFormatting)
      updateFormatting(editor.state)
      onCleanup(() => {
        closeLink()
        editor.destroy()
      })
    }, { flush: 'post' })

    function format(command) {
      command(editor.state, editor.dispatch, editor)
      editor.focus()
    }

    function openLink() {
      linkOpen.value = true
    }

    function cancelLink() {
      closeLink()
      editor.focus()
    }

    function link() {
      const command = linkCommand(href.value)
      if (!command) {
        linkError.value = 'Gib eine gültige Linkadresse ein.'
        return
      }
      closeLink()
      format(command)
    }

    return { blockFormats, cancelLink, format, formatCommands, formatting, host, href, link, linkError, linkId, linkOpen, openLink, tools }
  },
}
</script>

<template>
  <div
    class="markdown-toolbar"
    :class="{ 'markdown-toolbar-hidden': !document }"
    :inert.attr="document ? null : ''"
    :aria-hidden="!document"
    role="group"
    aria-label="Text formatieren"
  >
    <span class="markdown-tool">
      <select aria-label="Blockformat" :value="blockFormats[formatting.block] ? formatting.block : ''" @change="format(formatCommands[$event.target.value])">
        <option value="" disabled>Blockformat</option>
        <option v-for="(label, block) in blockFormats" :key="block" :value="block">{{ label }}</option>
      </select>
      <span class="markdown-tooltip" aria-hidden="true">Blockformat</span>
    </span>
    <span v-for="(label, tool) in tools" :key="tool" class="markdown-tool">
      <IconButton
        :icon="tool"
        :label="label"
        :title="null"
        :aria-pressed="!!formatting[tool]"
        :aria-expanded="tool === 'link' ? linkOpen : null"
        :aria-haspopup="tool === 'link' ? 'dialog' : null"
        @mousedown.prevent
        @click="tool === 'link' ? openLink() : format(formatCommands[tool])"
      />
      <span class="markdown-tooltip" aria-hidden="true">{{ label }}</span>
    </span>
    <div
      v-if="linkOpen"
      class="markdown-link"
      role="dialog"
      aria-label="Link einfügen"
      @keydown.esc.stop.prevent="cancelLink"
    >
      <label :for="linkId">Linkadresse</label>
      <input :id="linkId" v-focus v-model="href" inputmode="url" @keydown.enter.prevent="link">
      <button type="button" aria-label="Link übernehmen" @click="link">Übernehmen</button>
      <button type="button" @click="cancelLink">Abbrechen</button>
      <span v-if="linkError" role="alert">{{ linkError }}</span>
    </div>
  </div>
  <div class="markdown-writing">
    <div v-if="document" ref="host" class="markdown-editor"></div>
    <slot v-else />
  </div>
</template>

<style scoped>
.markdown-toolbar {
  position: relative;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.25rem;
}

.markdown-toolbar-hidden {
  visibility: hidden;
}

.markdown-toolbar select {
  min-block-size: 30px;
  max-inline-size: 100%;
}

.markdown-toolbar select:focus-visible,
.markdown-link button:focus-visible,
.markdown-link input:focus-visible {
  outline: 2px solid currentColor;
  outline-offset: 2px;
}

.markdown-tool {
  position: relative;
}

.markdown-tool :deep(.icon-button) {
  min-inline-size: 30px;
  min-block-size: 30px;
  padding: 0;
}

.markdown-tool :deep(.icon-button svg) {
  inline-size: 17px;
  block-size: 17px;
}

.markdown-tool :deep(.icon-button[aria-pressed='true']) {
  background: CanvasText;
  color: Canvas;
}

.markdown-tooltip {
  position: absolute;
  z-index: 1;
  inset-block-start: 100%;
  inset-inline-start: 0;
  visibility: hidden;
  padding: 0.125rem 0.375rem;
  white-space: nowrap;
  background: CanvasText;
  color: Canvas;
  pointer-events: none;
}

.markdown-tool:last-of-type .markdown-tooltip {
  inset-inline: auto 0;
}

.markdown-tool:hover .markdown-tooltip,
.markdown-tool:focus-within .markdown-tooltip {
  visibility: visible;
}

.markdown-link {
  position: absolute;
  z-index: 2;
  inset-block-start: calc(100% + 0.25rem);
  inset-inline-end: 0;
  box-sizing: border-box;
  inline-size: min(100%, 22rem);
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.375rem;
  padding: 0.5rem;
  border: 1px solid currentColor;
  border-radius: 0.375rem;
  background: Canvas;
  color: CanvasText;
}

.markdown-link input {
  flex: 1 1 12rem;
  min-inline-size: 0;
}

.markdown-link [role='alert'] {
  inline-size: 100%;
}

.markdown-writing {
  box-sizing: border-box;
  inline-size: 100%;
  block-size: var(--markdown-writing-height, clamp(10rem, 27vh, 15rem));
  overflow: auto;
  border: 1px solid currentColor;
  border-radius: 0.375rem;
}

.markdown-writing:focus-within {
  outline: 2px solid currentColor;
  outline-offset: 2px;
}

.markdown-editor {
  min-block-size: 100%;
  display: grid;
}

.markdown-editor :deep(.ProseMirror) {
  min-inline-size: 0;
  padding: 0.5rem;
  outline: none;
  overflow-wrap: anywhere;
}

.markdown-editor :deep(.ProseMirror > :first-child) {
  margin-block-start: 0;
}

.markdown-editor :deep(.ProseMirror > :last-child) {
  margin-block-end: 0;
}

.markdown-editor :deep(code) {
  background: #e8ebee;
  color: #17212b;
}

.markdown-editor :deep(pre) {
  overflow: auto;
}

@media (pointer: coarse) {
  .markdown-toolbar select,
  .markdown-tool :deep(.icon-button),
  .markdown-link button {
    min-block-size: 44px;
  }

  .markdown-tool :deep(.icon-button) {
    min-inline-size: 44px;
  }
}
</style>
