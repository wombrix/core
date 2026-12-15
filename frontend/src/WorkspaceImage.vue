<script>
import { t } from './i18n.js'
import FileUpload from './FileUpload.vue'
import IconButton from './IconButton.vue'
import { ref } from 'vue'

const maxBytes = 2 * 1024 * 1024
const accept = 'image/png,image/jpeg,image/webp'

export default {
  methods: { t },
  components: { IconButton, FileUpload },
  props: {
    image: { type: String, default: null },
    label: { type: String, required: true },
  },
  emits: ['change'],
  setup(_, { emit }) {
    const error = ref('')
    const reading = ref(false)

    function select(file) {
      if (file.size > maxBytes || !accept.split(',').includes(file.type)) {
        error.value = 'image.format'
        return
      }

      error.value = ''
      reading.value = true
      const reader = new FileReader()
      reader.onload = async () => {
        try {
          const preview = await createImageBitmap(file)
          preview.close()
          emit('change', reader.result)
        } catch {
          error.value = 'image.decode'
        } finally {
          reading.value = false
        }
      }
      reader.onerror = () => {
        reading.value = false
        error.value = 'image.read'
      }
      reader.readAsDataURL(file)
    }

    function remove() {
      error.value = ''
      emit('change', null)
    }

    return { accept, error, reading, select, remove }
  },
}
</script>

<template>
  <fieldset :disabled="reading" :aria-busy="reading">
    <legend>{{ label }}</legend>
    <div class="file-selection">
      <img v-if="image" :src="image" :alt="label">
      <FileUpload :label="t('image.select')" :accept="accept" @select="select" />
      <IconButton v-if="image" icon="remove" :label="t('image.remove')" @click="remove" />
    </div>
    <small>{{ t('image.format') }}</small>
    <p v-if="error" role="alert">{{ t(error) }}</p>
  </fieldset>
</template>
