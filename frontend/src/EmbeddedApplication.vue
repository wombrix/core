<script>
import { ref } from 'vue'

export default {
  props: {
    config: { type: Object, required: true },
  },
  emits: ['change'],
  setup(props, { emit }) {
    const title = ref(props.config.title)
    const url = ref(props.config.url)

    function save() {
      emit('change', { title: title.value, url: url.value })
    }

    return { title, url, save }
  },
}
</script>

<template>
  <section>
    <h2>{{ config.title }}</h2>
    <template v-if="config.url">
      <iframe :src="config.url" :title="config.title" sandbox="allow-forms allow-scripts" referrerpolicy="no-referrer"></iframe>
      <p><a :href="config.url" target="_blank" rel="noopener noreferrer">Anwendung direkt öffnen</a></p>
    </template>
    <p v-if="config.revoked" role="status">Die bisherige Adresse ist nicht mehr freigegeben.</p>
    <details>
      <summary>Einbettung bearbeiten</summary>
      <form @submit.prevent="save">
        <label>Titel <input v-model="title" required></label>
        <label>Freigegebene Adresse <input v-model="url" type="url"></label>
        <button type="submit">Einbettung speichern</button>
      </form>
    </details>
  </section>
</template>

<style scoped>
iframe {
  width: 100%;
  min-height: 12rem;
  border: 0;
}
</style>
