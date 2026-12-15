<script>
export default {
  props: { title: String, dirty: Boolean, busy: Boolean },
  emits: ['import'],
}
</script>

<script setup>
import { ref } from 'vue'
import { t } from './i18n.js'
import SettingsCard from './SettingsCard.vue'
import FileUpload from './FileUpload.vue'
import IconButton from './IconButton.vue'
import UiIcon from './UiIcon.vue'

defineProps()
defineEmits()
const archive = ref(null)
const dialog = ref()

function submit() {
  if (archive.value) dialog.value.showModal()
}
</script>

<template>
  <SettingsCard class="transfer" icon="exchange" :title="t('transfer.heading')">
    <section>
      <h3><UiIcon icon="download" />{{ t('transfer.export') }}</h3>
      <p>{{ t('transfer.exportHelp') }}</p>
      <a class="btn btn-primary" href="/api/workspace/export" download><UiIcon icon="download" />{{ t('transfer.download') }}</a>
    </section>
    <form :aria-label="t('transfer.import')" @submit.prevent="submit">
      <h3><UiIcon icon="upload" />{{ t('transfer.import') }}</h3>
      <p>{{ t('transfer.importHelp') }}</p>
      <FileUpload name="archive" accept=".zip,application/zip" :label="t('transfer.file')" @select="archive = $event" />
      <div v-if="archive" class="file-selection">
        <span>{{ archive.name }}</span>
        <IconButton icon="cancel" :label="t('file.clear')" @click="archive = null" />
      </div>
      <p class="overwrite"><UiIcon icon="warning" /><span>{{ t('transfer.target') }} <strong>{{ title }}</strong><br>{{ t('transfer.overwrite') }}</span></p>
      <IconButton type="submit" class="btn-primary" icon="upload" :disabled="!archive" :label="t('transfer.import')" :aria-busy="busy">
        <span>{{ t('transfer.import') }}</span>
      </IconButton>
    </form>
    <dialog ref="dialog" aria-labelledby="replace-title" aria-describedby="replace-detail">
      <h3 id="replace-title">{{ t('transfer.replace') }}</h3>
      <p id="replace-detail">{{ t('transfer.confirm', { title }) }} <strong v-if="dirty">{{ t('transfer.unsaved') }}</strong></p>
      <div class="control-row">
        <button type="button" class="btn" autofocus @click="dialog.close()">{{ t('action.cancel') }}</button>
        <IconButton class="btn-danger" icon="warning" :label="t('transfer.replace')" @click="dialog.close(); $emit('import', archive)">
          <span>{{ t('transfer.replace') }}</span>
        </IconButton>
      </div>
    </dialog>
  </SettingsCard>
</template>
