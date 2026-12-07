<script>
export default {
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
  </main>
  <footer>Version {{ version }}</footer>
</template>
