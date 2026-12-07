<script>
import MarkdownIt from 'markdown-it'
import { computed, ref } from 'vue'

const markdown = new MarkdownIt().disable('image')

export default {
  props: {
    config: { type: Object, required: true },
  },
  emits: ['change'],
  setup(props, { emit }) {
    const title = ref(props.config.title)
    const content = ref(props.config.content)
    const rendered = computed(() => markdown.render(props.config.content))

    function save() {
      emit('change', { title: title.value, content: content.value })
    }

    return { title, content, rendered, save }
  },
}
</script>

<template>
  <section>
    <h2>{{ config.title }}</h2>
    <div v-html="rendered"></div>
    <details>
      <summary>Text bearbeiten</summary>
      <form @submit.prevent="save">
        <label>Titel <input v-model="title" required></label>
        <label>Markdown <textarea v-model="content"></textarea></label>
        <button type="submit">Text speichern</button>
      </form>
    </details>
  </section>
</template>
