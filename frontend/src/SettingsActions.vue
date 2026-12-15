<script>
export default {
  props: { dirty: Boolean, saved: Boolean, invalid: Boolean },
  emits: ['discard'],
}
</script>

<script setup>
import { t } from './i18n.js'
import IconButton from './IconButton.vue'
defineProps()
defineEmits()
</script>

<template>
  <footer class="settings-actions">
    <small role="status">{{ dirty ? t('settings.dirty') : saved ? t('settings.saved') : '' }}</small>
    <IconButton v-if="dirty" icon="cancel" :label="t('settings.discard')" @click="$emit('discard')" />
    <IconButton class="btn-primary" icon="save" type="submit" :label="t('settings.save')" :disabled="!dirty || invalid">
      <span>{{ t('settings.save') }}</span>
    </IconButton>
  </footer>
</template>
