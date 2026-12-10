<script>
import { t } from './i18n.js'
import IconButton from './IconButton.vue'
import { ref } from 'vue'

const maxBytes = 2 * 1024 * 1024
const accept = 'image/png,image/jpeg,image/webp'

export default {
  methods: { t },
  components: { IconButton },
  props: {
    image: { type: String, default: null },
    label: { type: String, required: true },
  },
  emits: ['change'],
  setup(_, { emit }) {
    const error = ref('')
    const reading = ref(false)

    function select(event) {
      const field = event.target
      const [file] = field.files
      if (!file) return

      field.value = ''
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
  <fieldset :disabled="reading">
    <legend>{{ label }}</legend>
    <div class="control-row">
      <label>
        {{ t('image.select') }}
        <input :accept="accept" type="file" @change="select">
      </label>
      <IconButton v-if="image" icon="remove" :label="t('image.remove')" @click="remove" />
    </div>
    <p v-if="error" role="alert">{{ t(error) }}</p>
  </fieldset>
</template>
