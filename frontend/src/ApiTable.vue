<script>
import { computed, ref, watch } from 'vue'

export default {
  props: {
    config: { type: Object, required: true },
  },
  emits: ['change'],
  setup(props, { emit }) {
    const title = ref(props.config.title)
    const source = ref(props.config.source)
    const state = ref('idle')
    const rows = ref([])
    const columns = computed(() => [...new Set(rows.value.flatMap(Object.keys))])

    watch(() => props.config.source, async (id, _, onCleanup) => {
      if (!id) {
        state.value = 'idle'
        return
      }
      const controller = new AbortController()
      onCleanup(() => controller.abort())
      state.value = 'loading'
      try {
        const response = await fetch('/api/table?' + new URLSearchParams({ source: id }), { signal: controller.signal })
        if (!response.ok) throw new Error('Table unavailable')
        const result = await response.json()
        if (!controller.signal.aborted) {
          rows.value = result.rows
          state.value = 'ready'
        }
      } catch {
        if (!controller.signal.aborted) state.value = 'error'
      }
    }, { immediate: true })

    function save() {
      emit('change', { title: title.value, source: source.value })
    }

    return { title, source, state, rows, columns, save }
  },
}
</script>

<template>
  <section>
    <h2>{{ config.title }}</h2>
    <p v-if="state === 'loading'" role="status">Daten werden geladen.</p>
    <p v-else-if="state === 'error'" role="alert">Daten konnten nicht geladen werden.</p>
    <template v-else-if="state === 'ready'">
      <table v-if="rows.length">
        <thead><tr><th v-for="column in columns" :key="column" scope="col">{{ column }}</th></tr></thead>
        <tbody>
          <tr v-for="(row, index) in rows" :key="index">
            <td v-for="column in columns" :key="column">{{ row[column] }}</td>
          </tr>
        </tbody>
      </table>
      <p v-else>Keine Daten vorhanden.</p>
    </template>
    <details>
      <summary>Datenquelle bearbeiten</summary>
      <form @submit.prevent="save">
        <label>Titel <input v-model="title" required></label>
        <label>Quell-ID <input v-model="source"></label>
        <button type="submit">Datenquelle speichern</button>
      </form>
    </details>
  </section>
</template>
