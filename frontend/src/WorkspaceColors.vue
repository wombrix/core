<script>
import IconButton from './IconButton.vue'
import { ref, watch } from 'vue'
import { defaultWorkspaceTheme, themeStyles } from './workspaceTheme.js'

const fields = {
  background: 'Workspace-Hintergrund',
  tileBackground: 'Kachelhintergrund',
  tileText: 'Kacheltext',
}

export default {
  components: { IconButton },
  props: {
    theme: { type: Object, required: true },
  },
  emits: ['change'],
  setup(props, { emit }) {
    const draft = ref({})
    watch(() => JSON.stringify(props.theme), () => {
      draft.value = { ...defaultWorkspaceTheme, ...props.theme }
    }, { immediate: true })

    function reset() {
      draft.value = { ...defaultWorkspaceTheme }
      emit('change', {})
    }

    return { fields, draft, reset, themeStyles }
  },
}
</script>

<template>
  <form aria-label="Workspace-Farben" @submit.prevent="$emit('change', { ...draft })">
    <fieldset>
      <legend>Workspace-Farben</legend>
      <label v-for="(label, name) in fields" :key="name">
        {{ label }}
        <input v-model="draft[name]" type="color" :name="name">
      </label>
      <div class="theme-preview" :style="themeStyles(draft)">
        <span>Vorschau der Kachel</span>
      </div>
      <IconButton icon="save" label="Farben speichern" type="submit" />
      <IconButton icon="restore" label="Standardfarben wiederherstellen" @click="reset" />
    </fieldset>
  </form>
</template>

<style scoped>
label {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  margin-inline-end: 1rem;
}

.theme-preview {
  background: var(--workspace-background);
  border: 1px solid CanvasText;
  padding: 1rem;
  margin-block: 0.5rem;
}

.theme-preview span {
  display: inline-block;
  background: var(--brix-background);
  color: var(--brix-text);
  border: 1px solid currentColor;
  padding: 0.5rem;
}
</style>
