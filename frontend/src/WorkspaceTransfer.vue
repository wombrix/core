<script>
import { ref } from 'vue'

export default {
  props: {
    title: { type: String, required: true },
  },
  emits: ['import'],
  setup(props, { emit }) {
    const archive = ref(null)

    function select(event) {
      archive.value = event.target.files[0] ?? null
    }

    function submit() {
      if (archive.value && window.confirm(`Workspace „${props.title}“ ersetzen? Sein bisheriger Inhalt wird vollständig überschrieben.`)) {
        emit('import', archive.value)
      }
    }

    return { archive, select, submit }
  },
}
</script>

<template>
  <section aria-labelledby="workspace-transfer-heading">
    <h2 id="workspace-transfer-heading">Workspace-Transfer</h2>
    <p><a href="/api/workspace/export" download>Workspace als ZIP exportieren</a></p>
    <form aria-label="Workspace importieren" @submit.prevent="submit">
      <label>ZIP-Datei <input name="archive" type="file" accept=".zip,application/zip" required @change="select"></label>
      <p>Der Import überschreibt den gesamten Inhalt von <strong>{{ title }}</strong>.</p>
      <button type="submit" :disabled="!archive">Workspace ersetzen</button>
    </form>
  </section>
</template>
