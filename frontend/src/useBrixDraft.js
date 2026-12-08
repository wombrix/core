import { ref, watch } from 'vue'

export function useBrixDraft(props, emit) {
  const draft = ref()
  const error = ref('')
  watch(() => props.editing, () => {
    draft.value = JSON.parse(JSON.stringify(props.config))
    error.value = ''
  }, { immediate: true })
  watch(
    () => props.editing && JSON.stringify(draft.value) !== JSON.stringify(props.config),
    (dirty) => emit('dirty', dirty),
  )
  return { draft, error }
}
