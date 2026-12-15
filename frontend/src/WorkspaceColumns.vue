<script>
import { t } from './i18n.js'
import { ref, watch } from 'vue'
import { usePendingEdit } from './usePendingEdit.js'
import IconButton from './IconButton.vue'

export default {
  methods: { t },
  components: { IconButton },
  props: {
    columns: { type: Number, required: true },
    max: { type: Number, default: Number.MAX_SAFE_INTEGER },
    name: { type: String, default: 'columns' },
    label: String,
    formLabel: String,
    saveLabel: String,
  },
  emits: ['save'],
  setup(props, { emit }) {
    const value = ref(props.columns)
    usePendingEdit(() => value.value !== props.columns)
    watch([() => props.columns, () => props.max], ([columns]) => { value.value = columns })

    function submit() {
      if (Number.isSafeInteger(value.value) && value.value >= 1 && value.value <= props.max) emit('save', value.value)
    }

    return { submit, value }
  },
}
</script>

<template>
  <form class="control-row" :aria-label="formLabel ?? t('grid.tab')" @submit.prevent="submit">
    <label>{{ label ?? t('grid.columns') }} <input v-model="value" :name="name" type="number" min="1" :max="max" step="1" required></label>
    <IconButton type="submit" :disabled="value === columns" icon="save" :label="saveLabel ?? t('grid.saveColumns')" />
  </form>
</template>

<style scoped>
label {
  display: inline-flex;
  align-items: center;
  gap: var(--control-gap);
}

input {
  box-sizing: border-box;
  inline-size: calc(2ch + 1.75rem);
}
</style>
