<script>
import { computed, shallowRef } from 'vue'
import IconButton from './IconButton.vue'
import { useBrixDraft } from './useBrixDraft.js'

function httpsOrigin(value) {
  const authority = /^https:\/\/([^/?#]+)/i.exec(value)?.[1]
  if (!authority || authority.includes('@') || value.includes('\\')) return null
  return URL.canParse(value) ? new URL(value).origin : null
}

export default {
  components: { IconButton },
  props: {
    config: { type: Object, required: true },
    editing: Boolean,
    changePermission: Function,
  },
  emits: ['change', 'dirty'],
  setup(props, { emit }) {
    const { draft } = useBrixDraft({
      get editing() { return props.editing },
      get config() {
        const { title, url } = props.config
        return { title, url }
      },
    }, emit)
    const draftOrigin = computed(() => httpsOrigin(draft.value.url))
    const invalidUrl = computed(() => draft.value.url !== '' && !draftOrigin.value)
    const once = shallowRef(null)
    const frameUrl = computed(() => {
      if (props.config.frameStatus === 'allowed') return props.config.frameUrl
      if (props.config.frameStatus === 'pending' && once.value && once.value.origin === props.config.origin) return once.value.url
      return null
    })

    function save() {
      if (invalidUrl.value) return
      emit('change', { title: draft.value.title, url: draft.value.url })
    }

    async function requestPermission(action) {
      const { origin } = props.config
      const result = await props.changePermission(action, origin)
      if (!result) return
      once.value = action === 'once' ? { origin, url: result.frameUrl } : null
    }

    return { draft, draftOrigin, invalidUrl, frameUrl, save, requestPermission }
  },
}
</script>

<template>
  <section>
    <div v-if="editing || $slots.settings" class="brix-editor compact-icons">
      <form v-if="editing" @submit.prevent="save">
        <label>Titel <input v-model="draft.title" required></label>
        <label>HTTPS-Adresse <input v-model.trim="draft.url" type="url" :aria-invalid="invalidUrl"></label>
        <p v-if="invalidUrl" role="status">Gib eine vollständige HTTPS-Adresse ohne Zugangsdaten ein.</p>
        <p v-if="draftOrigin" class="frame-origin">Zielursprung <strong>{{ draftOrigin }}</strong>. Wenn du einen neuen Zielursprung speicherst, lädt WomBrix ihn in deinem Workspace künftig automatisch.</p>
        <IconButton icon="done" label="Einbettung speichern" type="submit" :disabled="invalidUrl" />
      </form>
      <slot name="settings" />
    </div>
    <div class="brix-content">
      <h2>{{ config.title }}</h2>
      <iframe v-if="frameUrl" :key="config.url" :src="frameUrl" :title="config.title" referrerpolicy="no-referrer"></iframe>
      <p v-if="config.frameStatus === 'blocked'" role="status">Die Instanzrichtlinie sperrt diese Einbettung.<template v-if="config.origin"> Zielursprung: {{ config.origin }}</template></p>
      <template v-else-if="config.frameStatus === 'pending'">
        <p v-if="!frameUrl" role="status">Persönliche Freigabe ausstehend. Zielursprung: <strong>{{ config.origin }}</strong></p>
        <button v-if="!frameUrl" type="button" data-frame-action="once" @click="requestPermission('once')">Einmal laden</button>
        <button type="button" data-frame-action="always" @click="requestPermission('always')">In diesem Workspace immer laden</button>
      </template>
      <p v-else-if="config.frameStatus === 'empty'" role="status">Keine Anwendung eingerichtet.</p>
      <template v-if="frameUrl">
        <p><a :href="config.url" target="_blank" rel="noopener noreferrer">Anwendung direkt öffnen</a></p>
      </template>
      <button v-if="config.frameStatus === 'allowed' || config.frameApproved" type="button" data-frame-action="revoke" @click="requestPermission('revoke')">Persönliche Freigabe widerrufen</button>
    </div>
  </section>
</template>

<style scoped>
iframe {
  display: block;
  width: 100%;
  min-height: 12rem;
  border: 0;
}
</style>
