<script>
import { t } from './i18n.js'
import IconButton from './IconButton.vue'
import { computed, ref, watch } from 'vue'
import { useBrixDraft } from './useBrixDraft.js'

export default {
  methods: { t },
  components: { IconButton },
  props: {
    config: { type: Object, required: true },
    editing: Boolean,
  },
  emits: ['change', 'dirty'],
  setup(props, { emit }) {
    const { draft } = useBrixDraft(props, emit)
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
      emit('change', { title: draft.value.title, source: draft.value.source })
    }

    return { draft, state, rows, columns, save }
  },
}
</script>

<template>
  <section>
    <div v-if="editing || $slots.settings" class="brix-editor compact-icons">
      <form v-if="editing" @submit.prevent="save">
        <label class="title-field">{{ t('field.title') }} <input v-model="draft.title" required></label>
        <div class="control-row">
          <label>{{ t('api.source') }} <input v-model="draft.source"></label>
          <IconButton icon="done" :label="t('api.save')" type="submit" />
        </div>
      </form>
      <slot name="settings" />
    </div>
    <div class="brix-content">
      <h2>{{ config.title }}</h2>
      <p v-if="state === 'loading'" role="status">{{ t('api.loading') }}</p>
      <p v-else-if="state === 'error'" role="alert">{{ t('api.loadFailed') }}</p>
      <template v-else-if="state === 'ready'">
        <table v-if="rows.length">
          <thead><tr><th v-for="column in columns" :key="column" scope="col">{{ column }}</th></tr></thead>
          <tbody>
            <tr v-for="(row, index) in rows" :key="index">
              <td v-for="column in columns" :key="column">{{ row[column] }}</td>
            </tr>
          </tbody>
        </table>
        <p v-else>{{ t('api.empty') }}</p>
      </template>
    </div>
  </section>
</template>
