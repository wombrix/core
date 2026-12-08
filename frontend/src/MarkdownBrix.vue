<script>
import MarkdownIt from 'markdown-it'
import { computed } from 'vue'
import { useBrixDraft } from './useBrixDraft.js'

const markdown = new MarkdownIt().disable('image')

export default {
  props: {
    config: { type: Object, required: true },
    editing: Boolean,
  },
  emits: ['change', 'dirty'],
  setup(props, { emit }) {
    const { draft } = useBrixDraft(props, emit)
    const rendered = computed(() => markdown.render(props.config.content))

    function save() {
      emit('change', { title: draft.value.title, content: draft.value.content })
    }

    return { draft, rendered, save }
  },
}
</script>

<template>
  <section>
    <h2>{{ config.title }}</h2>
    <div v-html="rendered"></div>
    <form v-if="editing" @submit.prevent="save">
      <label>Titel <input v-model="draft.title" required></label>
      <label>Markdown <textarea v-model="draft.content"></textarea></label>
      <button type="submit">Text speichern</button>
    </form>
  </section>
</template>
