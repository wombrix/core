<script>
export default {
  props: { settings: Object, design: String, sample: Boolean, save: Function },
  emits: ['dirty'],
}
</script>

<script setup>
import { computed, ref, watch } from 'vue'
import { t } from './i18n.js'
import { workspaceDesigns } from './workspaceDesigns.js'
import { themeStyles } from './workspaceTheme.js'
import { imageStyle } from './imageStyle.js'
import BrixPanel from './BrixPanel.vue'
import IconButton from './IconButton.vue'
import WorkspaceImage from './WorkspaceImage.vue'
import WorkspaceDesignPicker from './WorkspaceDesignPicker.vue'
import SettingsActions from './SettingsActions.vue'

const props = defineProps()
const emit = defineEmits()
const fields = {
  background: 'workspace.background',
  tileBackground: 'brix.background',
  tileText: 'brix.text',
}
const design = ref()
const overrides = ref()
const image = ref()
const saved = ref(false)
const defaults = computed(() => workspaceDesigns[design.value].theme)
const colors = computed(() => ({ ...defaults.value, ...overrides.value }))
const original = computed(() => props.settings.theme ?? {})
const originalImage = computed(() => props.settings.backgroundImage ?? null)

function discard() {
  design.value = props.design
  overrides.value = { ...original.value }
  image.value = originalImage.value
  saved.value = false
}

watch([() => props.design, () => JSON.stringify(original.value), originalImage], discard, { immediate: true })
const patch = computed(() => {
  const changes = {}
  if (design.value !== props.design) changes.design = design.value
  if (image.value !== originalImage.value) changes.backgroundImage = image.value
  if (Object.keys(fields).some(key => overrides.value[key] !== original.value[key])) changes.theme = overrides.value
  return changes
})
const dirty = computed(() => Object.keys(patch.value).length > 0)
watch(dirty, value => emit('dirty', value))

function update(name, value) {
  if (value === defaults.value[name] && !Object.hasOwn(original.value, name)) delete overrides.value[name]
  else overrides.value[name] = value
}

async function submit() {
  saved.value = await props.save(patch.value)
}
</script>

<template>
  <form :aria-label="t('design.appearance')" class="appearance" @submit.prevent="submit">
    <WorkspaceDesignPicker v-if="!sample" v-model="design" />
    <fieldset>
      <legend>{{ t('workspace.colors') }}</legend>
      <label v-for="(label, name) in fields" :key="name" class="color-field">
        {{ t(label) }}
        <code>{{ colors[name] }}</code>
        <input :value="colors[name]" type="color" :name="name" @input="update(name, $event.target.value)">
      </label>
      <IconButton icon="restore" :label="t('appearance.reset')" @click="overrides = {}">
        <span>{{ t('appearance.reset') }}</span>
      </IconButton>
    </fieldset>
    <div class="theme-preview" :data-design="design" :style="{ ...themeStyles(colors), backgroundImage: imageStyle(image) }">
      <BrixPanel :title="t('appearance.preview')">
        <div class="brix-body"><div class="brix-content">{{ t('design.sampleContent') }}</div></div>
      </BrixPanel>
    </div>
    <WorkspaceImage :label="t('workspace.image')" :image="image" @change="image = $event" />
    <SettingsActions :dirty="dirty" :saved="saved" @discard="discard" />
  </form>
</template>
