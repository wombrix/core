<script>
import { t } from './i18n.js'
import IconButton from './IconButton.vue'
import { ref, watch } from 'vue'
import { defaultWorkspaceTheme, themeStyles } from './workspaceTheme.js'

const fields = {
  background: 'workspace.background',
  tileBackground: 'brix.background',
  tileText: 'brix.text',
}

export default {
  methods: { t },
  components: { IconButton },
  props: {
    theme: { type: Object, required: true },
    themeDefaults: { type: Object, default: () => defaultWorkspaceTheme },
  },
  emits: ['change'],
  setup(props, { emit }) {
    const draft = ref({})
    watch(() => JSON.stringify([props.themeDefaults, props.theme]), () => {
      draft.value = { ...props.themeDefaults, ...props.theme }
    }, { immediate: true })

    function save() {
      const colors = Object.fromEntries(Object.entries(draft.value).filter(([field, value]) =>
        Object.hasOwn(props.theme, field) || value !== props.themeDefaults[field],
      ))
      emit('change', colors)
    }

    function reset() {
      draft.value = { ...props.themeDefaults }
      emit('change', {})
    }

    return { fields, draft, save, reset, themeStyles }
  },
}
</script>

<template>
  <form :aria-label="t('workspace.colors')" @submit.prevent="save">
    <fieldset>
      <legend>{{ t('workspace.colors') }}</legend>
      <label v-for="(label, name) in fields" :key="name">
        {{ t(label) }}
        <input v-model="draft[name]" type="color" :name="name">
      </label>
      <div class="theme-preview" :style="themeStyles(draft)">
        <span>{{ t('appearance.preview') }}</span>
      </div>
      <div class="control-row">
        <IconButton icon="save" :label="t('appearance.save')" type="submit" />
        <IconButton icon="restore" :label="t('appearance.reset')" @click="reset" />
      </div>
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
