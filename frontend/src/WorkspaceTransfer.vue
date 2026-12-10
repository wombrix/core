<script>
import { t } from './i18n.js'
import { ref } from 'vue'

export default {
  methods: { t },
  props: {
    title: { type: String, required: true },
  },
  emits: ['import'],
  setup(props, { emit }) {
    const archive = ref(null)

    function select(event) {
      archive.value = event.target.files[0] ?? null
    }

    function submit() {
      if (archive.value && window.confirm(t('transfer.confirm', { title: props.title }))) {
        emit('import', archive.value)
      }
    }

    return { archive, select, submit }
  },
}
</script>

<template>
  <section aria-labelledby="workspace-transfer-heading">
    <h2 id="workspace-transfer-heading">{{ t('transfer.heading') }}</h2>
    <p><a href="/api/workspace/export" download>{{ t('transfer.export') }}</a></p>
    <form :aria-label="t('transfer.import')" @submit.prevent="submit">
      <label>{{ t('transfer.file') }} <input name="archive" type="file" accept=".zip,application/zip" required @change="select"></label>
      <p>{{ t('transfer.target') }} <strong>{{ title }}</strong>. {{ t('transfer.overwrite') }}</p>
      <button type="submit" :disabled="!archive">{{ t('transfer.replace') }}</button>
    </form>
  </section>
</template>
