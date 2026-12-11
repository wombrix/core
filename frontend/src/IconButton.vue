<script>
const paths = {
  plus: 'M12 5v14M5 12h14',
  save: 'M4 3h13l4 4v14H3V3zm3 0v7h10V3M7 21v-7h10v7',
  cancel: 'm6 6 12 12M18 6 6 18',
  left: 'm10 5-7 7 7 7m-7-7h18',
  right: 'm14 5 7 7-7 7m7-7H3',
  settings: 'M10 3h4l1 3 3 1 3 4-2 2v3l-2 3-3-1-2 3-3-2-3 1-2-3 1-3-2-2 2-4 3-1zM15 12a3 3 0 1 0-6 0 3 3 0 0 0 6 0',

  bold: 'M6 4h7a4 4 0 0 1 0 8H6m7 0h1a4 4 0 0 1 0 8H6V4',
  italic: 'M11 4h8M5 20h8M15 4 9 20',
  bullets: 'M10 6h10M10 12h10M10 18h10M4 6h.01M4 12h.01M4 18h.01',
  numbering: 'M11 7h9m-9 10h9M4 4h2v6m-2 0h4m-4 4h2a2 2 0 0 1 0 4l-2 2h4',
  inlineCode: 'm8 6-6 6 6 6m8-12 6 6-6 6m-3-15-2 18',
  codeBlock: 'M3 5h18v14H3zm6 4-3 3 3 3m6-6 3 3-3 3',
  link: 'M10 13a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-2 2m3 5a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l2-2',
  edit: 'M12 20h9M16 4l4 4M4 20l4-.9L21 6l-4-4L4 15z',
  done: 'm4 12 5 5L20 6',
  up: 'm6 11 6-6 6 6M12 5v14',
  down: 'm6 13 6 6 6-6M12 19V5',
  maximize: 'M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5',
  restore: 'M3 8h5V3m13 5h-5V3M8 21v-5H3m13 5v-5h5',
  collapse: 'M5 10l7 7 7-7',
  expand: 'm5 14 7-7 7 7',
  remove: 'M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5',
}
export default {
  props: {
    icon: { type: String, required: true },
    label: { type: String, required: true },
    type: { type: String, default: 'button' },
  },
  setup() {
    return { paths }
  },
}
</script>

<template>
  <button :type="type" class="btn icon-button" :aria-label="label" :data-tooltip="label">
    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24">
      <path :d="paths[icon]" />
    </svg>
    <slot />
  </button>
</template>
