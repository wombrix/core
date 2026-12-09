<script>
import { computed, ref, shallowRef, watch } from 'vue'
import { markdown, visualDocument } from './markdownEditor.js'
import MarkdownVisualEditor from './MarkdownVisualEditor.vue'
import { useBrixDraft } from './useBrixDraft.js'

export default {
  components: { MarkdownVisualEditor },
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
      visual.value = visualDocument(draft.value.content)
      sourceNotice.value = !visual.value
    }

    function openSource() {
      visual.value = null
      sourceNotice.value = false
    }

    watch(() => props.editing, (editing) => {
      if (editing) openVisual()
    }, { immediate: true })

    function save() {
      emit('change', { title: draft.value.title, content: draft.value.content })
    }

    return { draft, rendered, visual, sourceNotice, openVisual, openSource, save }
  },
}
</script>

<template>
  <section>
    <h2>{{ config.title }}</h2>
    <div v-html="rendered"></div>
    <form v-if="editing" @submit.prevent="save">
      <label>Titel <input v-model="draft.title" required></label>
      <div role="group" aria-label="Bearbeitungsmodus">
        <button type="button" data-mode="visual" :aria-pressed="!!visual" :disabled="!!visual" @click="openVisual">Visuell</button>
        <button type="button" data-mode="source" :aria-pressed="!visual" @click="openSource">Markdown-Quelltext</button>
      </div>
      <p v-if="sourceNotice" role="status">Dieser Inhalt bleibt im Quelltext bearbeitbar, damit die Markdown-Syntax erhalten bleibt.</p>
      <MarkdownVisualEditor v-if="visual" :document="visual" @update="draft.content = $event" />
      <label v-else>Markdown <textarea v-model="draft.content"></textarea></label>
      <button type="submit">Text speichern</button>
    </form>
  </section>
</template>
