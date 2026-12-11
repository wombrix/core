<script setup>
import { t } from './i18n.js'

defineProps({ title: String })
</script>

<template>
  <div class="brix-panel">
    <div class="brix-actions compact-icons" :aria-label="t('brix.actions')" role="group">
      <h2 v-if="title !== undefined" class="brix-collapsed-title">{{ title }}</h2>
      <slot name="actions" />
    </div>
    <slot />
  </div>
</template>
