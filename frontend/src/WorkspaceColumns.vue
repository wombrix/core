<script>
import { ref } from 'vue'

export default {
  props: { columns: { type: Number, required: true } },
  emits: ['save'],
  setup(props, { emit }) {
    const value = ref(props.columns)
    const max = Number.MAX_SAFE_INTEGER

    function submit() {
      if (Number.isSafeInteger(value.value) && value.value >= 1) emit('save', value.value)
    }

    return { max, submit, value }
  },
}
</script>

<template>
  <form aria-label="Tab-Raster" @submit.prevent="submit">
    <label>Spalten <input v-model="value" name="columns" type="number" min="1" :max="max" step="1" required></label>
    <button type="submit">Spalten speichern</button>
  </form>
</template>
