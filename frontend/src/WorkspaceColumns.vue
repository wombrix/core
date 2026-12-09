<script>
import { ref, watch } from 'vue'
import IconButton from './IconButton.vue'

export default {
  components: { IconButton },
  props: {
    columns: { type: Number, required: true },
    max: { type: Number, default: Number.MAX_SAFE_INTEGER },
    name: { type: String, default: 'columns' },
    label: { type: String, default: 'Spalten' },
    formLabel: { type: String, default: 'Tab-Raster' },
    saveLabel: { type: String, default: 'Spalten speichern' },
  },
  emits: ['save'],
  setup(props, { emit }) {
    const value = ref(props.columns)
    watch([() => props.columns, () => props.max], ([columns]) => { value.value = columns })

    function submit() {
      if (Number.isSafeInteger(value.value) && value.value >= 1 && value.value <= props.max) emit('save', value.value)
    }

    return { submit, value }
  },
}
</script>

<template>
  <form :aria-label="formLabel" @submit.prevent="submit">
    <label>{{ label }} <input v-model="value" :name="name" type="number" min="1" :max="max" step="1" required></label>
    <IconButton type="submit" icon="save" :label="saveLabel" />
  </form>
</template>

<style scoped>
input {
  box-sizing: border-box;
  inline-size: calc(2ch + 1.75rem);
}
</style>
