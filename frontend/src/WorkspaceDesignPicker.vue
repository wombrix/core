<script>
export default {
  props: { design: { type: String, required: true } },
  emits: ['save'],
}
</script>

<script setup>
import { ref, watch } from 'vue'
import { t } from './i18n.js'
import { workspaceDesigns } from './workspaceDesigns.js'
import { themeStyles } from './workspaceTheme.js'
import BrixPanel from './BrixPanel.vue'
import IconButton from './IconButton.vue'

const props = defineProps()
const emit = defineEmits()
const draft = ref(props.design)
watch(() => props.design, (design) => { draft.value = design })
</script>

<template>
  <form @submit.prevent="emit('save', draft)">
    <fieldset>
      <legend>{{ t('design.label') }}</legend>
      <div class="design-options">
        <div v-for="(option, id) in workspaceDesigns" :key="id" class="design-option">
          <label class="form-check">
            <input v-model="draft" class="form-check-input" type="radio" name="design" :value="id">
            <span class="form-check-label">{{ t(option.label) }}</span>
          </label>
          <div class="design-sample" :data-design="id" :style="themeStyles(option.theme)" inert>
            <BrixPanel :title="t('design.sampleTitle')">
              <template #actions>
                <IconButton icon="maximize" :label="t('brix.maximize')" />
                <IconButton icon="collapse" :label="t('brix.collapse')" />
              </template>
              <div class="brix-body"><div class="brix-content">{{ t('design.sampleContent') }}</div></div>
            </BrixPanel>
          </div>
        </div>
      </div>
      <button class="btn btn-primary" type="submit" :disabled="draft === design">{{ t('design.save') }}</button>
    </fieldset>
  </form>
</template>

<style scoped>
.design-options {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem;
  margin-block-end: 0.75rem;
}

.design-option {
  flex: 0 1 17rem;
  min-inline-size: 0;
}

.design-sample {
  padding: 0.5rem;
  background: var(--workspace-background);
  border-radius: var(--radius);
}
</style>
