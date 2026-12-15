<script>
export default {
  props: { icon: String, title: String },
}
</script>

<script setup>
import UiIcon from './UiIcon.vue'
defineProps()
</script>

<template>
  <section class="settings-card card" :aria-label="title">
    <h2><UiIcon :icon="icon" />{{ title }}</h2>
    <slot />
  </section>
</template>
