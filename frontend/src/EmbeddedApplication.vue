<script>
import IconButton from './IconButton.vue'
import { useBrixDraft } from './useBrixDraft.js'

export default {
  components: { IconButton },
  props: {
    config: { type: Object, required: true },
    editing: Boolean,
  },
  emits: ['change', 'dirty'],
  setup(props, { emit }) {
    const { draft } = useBrixDraft(props, emit)

    function save() {
      emit('change', { title: draft.value.title, url: draft.value.url })
    }

    return { draft, save }
  },
}
</script>

<template>
  <section>
    <div v-if="editing || $slots.settings" class="brix-editor compact-icons">
      <form v-if="editing" @submit.prevent="save">
        <label>Titel <input v-model="draft.title" required></label>
        <label>Freigegebene Adresse <input v-model="draft.url" type="url"></label>
        <IconButton icon="done" label="Einbettung speichern" type="submit" />
      </form>
      <slot name="settings" />
    </div>
    <div class="brix-content">
      <h2>{{ config.title }}</h2>
      <template v-if="config.url">
        <iframe :src="config.url" :title="config.title" sandbox="allow-forms allow-scripts" referrerpolicy="no-referrer"></iframe>
        <p><a :href="config.url" target="_blank" rel="noopener noreferrer">Anwendung direkt öffnen</a></p>
      </template>
      <p v-if="config.revoked" role="status">Die bisherige Adresse ist nicht mehr freigegeben.</p>
    </div>
  </section>
</template>

<style scoped>
iframe {
  width: 100%;
  min-height: 12rem;
  border: 0;
}
</style>
