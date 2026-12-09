<script>
import IconButton from './IconButton.vue'
import { ref } from 'vue'

const maxBytes = 2 * 1024 * 1024
const accept = 'image/png,image/jpeg,image/webp'

export default {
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
        error.value = 'Wähle ein PNG-, JPEG- oder WebP-Bild bis 2 MiB.'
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
          error.value = 'Das ausgewählte Bild konnte nicht dekodiert werden.'
        } finally {
          reading.value = false
        }
      }
      reader.onerror = () => {
        reading.value = false
        error.value = 'Das Bild konnte nicht gelesen werden.'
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
    <label>
      Bild auswählen oder ersetzen
      <input :accept="accept" type="file" @change="select">
    </label>
    <p v-if="error" role="alert">{{ error }}</p>
    <IconButton v-if="image" icon="remove" label="Bild entfernen" @click="remove" />
  </fieldset>
</template>
