<script>
export default {
  props: { label: String, accept: String, name: String },
  emits: ['select'],
}
</script>

<script setup>
import { ref } from 'vue'
import { t } from './i18n.js'
import UiIcon from './UiIcon.vue'

defineProps()
const emit = defineEmits()
const field = ref()
const dragging = ref(false)

function select([file]) {
  dragging.value = false
  if (field.value.matches(':disabled') || !file) return
  field.value.value = ''
  emit('select', file)
}
</script>

<template>
  <label class="file-drop" :class="{ dragging }" @dragover.prevent="dragging = true"
    @dragleave="dragging = false" @drop.prevent="select($event.dataTransfer.files)">
    <input ref="field" class="visually-hidden" type="file" :name="name" :accept="accept"
      :aria-label="label" @change="select($event.target.files)">
    <span><UiIcon icon="upload" />{{ label }}</span>
    <small>{{ t('file.drop') }}</small>
  </label>
</template>
