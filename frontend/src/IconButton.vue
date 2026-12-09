<script>
const paths = {
  edit: 'M12 20h9M16 4l4 4M4 20l4-.9L21 6l-4-4L4 15z',
  done: 'm4 12 5 5L20 6',
  up: 'm6 11 6-6 6 6M12 5v14',
  down: 'm6 13 6 6 6-6M12 19V5',
  remove: 'M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5',
}
export default {
  props: {
    icon: { type: String, required: true },
    label: { type: String, required: true },
  },
  setup() {
    return { paths }
  },
}
</script>

<template>
  <button type="button" class="icon-button" :aria-label="label" :title="label">
    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24">
      <path :d="paths[icon]" />
    </svg>
  </button>
</template>
