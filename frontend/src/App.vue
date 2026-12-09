<script>
import Workspace from './Workspace.vue'

export default {
  components: { Workspace },
  props: {
    version: {
      type: String,
      default: 'dev',
    },
  },
}
</script>

<template>
  <main>
    <Workspace>
      <template #appearance-settings="props">
        <slot name="appearance-settings" v-bind="props" />
      </template>
    </Workspace>
  </main>
  <footer>Version {{ version }}</footer>
</template>
