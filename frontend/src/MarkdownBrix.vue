<script>
import { t } from './i18n.js'
import IconButton from './IconButton.vue'
import { computed, ref, shallowRef, watch } from 'vue'
import { markdown, visualDocument } from './markdownEditor.js'
import MarkdownVisualEditor from './MarkdownVisualEditor.vue'
import { useBrixDraft } from './useBrixDraft.js'

export default {
  methods: { t },
  components: { IconButton, MarkdownVisualEditor },
  props: {
    config: { type: Object, required: true },
    editing: Boolean,
  },
  emits: ['change', 'dirty'],
  setup(props, { emit }) {
    const { draft } = useBrixDraft(props, emit)
    const rendered = computed(() => markdown.render(props.config.content))
    const visual = shallowRef(null)
    const sourceNotice = ref(false)

    function openVisual() {
      if (visual.value) return
      visual.value = visualDocument(draft.value.content)
      sourceNotice.value = !visual.value
    }

    function openSource() {
      visual.value = null
      sourceNotice.value = false
    }

    watch(() => props.editing, (editing) => {
      if (editing) {
        visual.value = null
        openVisual()
      }
    }, { immediate: true })

    function save() {
      emit('change', { title: draft.value.title, content: draft.value.content })
    }

    return { draft, rendered, visual, sourceNotice, openVisual, openSource, save }
  },
}
</script>

<template>
  <section class="markdown-note">
    <div v-if="editing || $slots.settings" class="brix-editor compact-icons">
      <form v-if="editing" class="markdown-form" @submit.prevent="save">
        <div class="markdown-title-row">
          <label class="title-field">{{ t('field.title') }} <input v-model="draft.title" required></label>
          <IconButton icon="done" :label="t('markdown.save')" type="submit" class="markdown-save" />
        </div>
        <div class="markdown-mode" role="group" :aria-label="t('markdown.mode')">
          <button type="button" data-mode="visual" :aria-pressed="!!visual" @click="openVisual">{{ t('markdown.visual') }}</button>
          <button type="button" data-mode="source" :aria-label="t('markdown.source')" :aria-pressed="!visual" @click="openSource">{{ t('markdown.name') }}</button>
        </div>
        <MarkdownVisualEditor :document="visual" @update="draft.content = $event">
          <textarea v-model="draft.content" class="markdown-source" :aria-label="t('markdown.source')" spellcheck="false"></textarea>
        </MarkdownVisualEditor>
        <p v-if="sourceNotice" class="markdown-notice" role="status">{{ t('markdown.sourceNotice') }}</p>
      </form>
      <slot name="settings" />
    </div>
    <div class="brix-content">
      <h2>{{ config.title }}</h2>
      <div v-html="rendered"></div>
    </div>
  </section>
</template>

<style scoped>
.markdown-form {
  display: grid;
  gap: 0.375rem;
  min-inline-size: 0;
}

.markdown-title-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: end;
  gap: var(--control-gap);
}

.markdown-title-row label {
  display: grid;
  gap: 0.125rem;
  min-inline-size: 0;
}

.markdown-title-row input {
  box-sizing: border-box;
  inline-size: 100%;
  min-inline-size: 0;
}

.markdown-mode {
  display: flex;
  gap: 0.25rem;
  flex-wrap: wrap;
}

.markdown-mode button,
.markdown-save {
  min-block-size: 30px;
  padding-inline: 0.5rem;
}

.markdown-mode button[aria-pressed='true'] {
  background: CanvasText;
  color: Canvas;
  border-color: CanvasText;
}

.markdown-mode button:focus-visible,
.markdown-save:focus-visible,
.markdown-title-row input:focus-visible {
  outline: 2px solid currentColor;
  outline-offset: 2px;
}

.markdown-source {
  display: block;
  box-sizing: border-box;
  inline-size: 100%;
  block-size: 100%;
  border: 0;
  background: transparent;
  color: inherit;
  font: 0.875rem/1.5 ui-monospace, monospace;
  padding: 0.5rem;
  overflow: auto;
  resize: none;
}

.markdown-source:focus {
  outline: none;
}

.markdown-notice {
  margin: 0;
}

@media (pointer: coarse) {
  .markdown-mode button,
  .markdown-save {
    min-block-size: 44px;
  }
}
</style>
