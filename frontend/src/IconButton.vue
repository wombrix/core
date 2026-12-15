<script>
import UiIcon from './UiIcon.vue'

export default {
  components: { UiIcon },
  props: {
    icon: { type: String, required: true },
    label: { type: String, required: true },
    type: { type: String, default: 'button' },
  },
}
</script>

<template>
  <button :type="type" class="btn icon-button" :aria-label="label" :data-tooltip="label" :data-icon="icon">
    <UiIcon :icon="icon" />
    <slot />
  </button>
</template>
