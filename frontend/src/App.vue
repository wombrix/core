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
    <h1>WomBrix</h1>
    <Workspace />
  </main>
  <footer>Version {{ version }}</footer>
</template>
