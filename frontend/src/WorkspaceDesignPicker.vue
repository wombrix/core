<script setup>
import { t } from './i18n.js'
import { workspaceDesigns } from './workspaceDesigns.js'
import { themeStyles } from './workspaceTheme.js'
import BrixPanel from './BrixPanel.vue'
import UiIcon from './UiIcon.vue'

const design = defineModel()
</script>

<template>
  <fieldset>
    <legend>{{ t('design.label') }}</legend>
    <div class="design-options">
      <div v-for="(option, id) in workspaceDesigns" :key="id" class="design-option">
        <label>
          <input v-model="design" class="form-check-input" type="radio" name="design" :value="id">
          {{ t(option.label) }}
          <UiIcon v-if="design === id" icon="done" />
        </label>
        <div class="design-sample" :data-design="id" :style="themeStyles(option.theme)" inert>
          <BrixPanel :title="t('design.sampleTitle')">
            <template #actions><UiIcon icon="collapse" /></template>
            <div class="brix-body"><div class="brix-content">{{ t('design.sampleContent') }}</div></div>
          </BrixPanel>
        </div>
      </div>
    </div>
  </fieldset>
</template>
