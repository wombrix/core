import { inject, watchEffect } from 'vue'

export const pendingEdits = Symbol()

// Track independent forms until they are saved, reset or unmounted.
export function usePendingEdit(changed) {
  const forms = inject(pendingEdits, new Set())
  watchEffect(onCleanup => {
    if (changed()) forms.add(changed)
    onCleanup(() => forms.delete(changed))
  })
}
