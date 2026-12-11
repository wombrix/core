<script>
import { t } from './i18n.js'
import { onMounted, ref } from 'vue'
import logoUrl from './assets/logo.png'
import WorkspaceImage from './WorkspaceImage.vue'
import WorkspaceColors from './WorkspaceColors.vue'
import Workspace from './Workspace.vue'

export default {
  methods: { t },
  components: { Workspace, WorkspaceColors, WorkspaceImage },
  setup() {
    const accountActions = ref(null)
    onMounted(() => {
      const logoutForm = document.querySelector('body > form[action="/logout"]')
      if (logoutForm) accountActions.value.append(logoutForm)
    })

    const pinned = ref(false)
    const dismissed = ref(false)
    const hovered = ref(false)

    function toggleVersion() {
      pinned.value = !pinned.value
      dismissed.value = !pinned.value
    }

    function dismissVersion() {
      pinned.value = false
      dismissed.value = true
    }

    function resetVersion() {
      pinned.value = false
      dismissed.value = false
    }

    function pointAtLogo(event) {
      hovered.value = event.pointerType === 'mouse'
    }

    function leaveLogo() {
      hovered.value = false
      dismissed.value = false
    }

    return { accountActions, logoUrl, pinned, dismissed, hovered, toggleVersion, dismissVersion, resetVersion, pointAtLogo, leaveLogo }
  },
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
    <Workspace toolbar-target="#workspace-heading-actions">
      <template #heading="{ title, headingId }">
        <header class="workspace-heading workspace-chrome">
          <h1 :id="headingId">{{ title }}</h1>
          <button
            type="button"
            class="workspace-logo"
            :aria-label="'WomBrix ' + version"
            :data-pinned="pinned"
            :data-dismissed="dismissed"
            :data-hovered="hovered"
            @click="toggleVersion"
            @keydown.esc.stop="dismissVersion"
            @focusout="resetVersion"
            @pointerenter="pointAtLogo"
            @pointerleave="leaveLogo"
          >
            <img :src="logoUrl" alt="" width="48" height="48">
            <span class="logo-version" aria-hidden="true">WomBrix {{ version }}</span>
          </button>
          <div class="workspace-heading-actions">
            <div id="workspace-heading-actions"></div>
            <div ref="accountActions"></div>
          </div>
        </header>
      </template>
      <template #appearance-settings="props">
        <WorkspaceColors
          :theme="props.settings.theme ?? {}"
          :theme-defaults="props.designTheme"
          @change="props.saveSettings({ theme: $event })"
        />
        <WorkspaceImage
          :label="t('workspace.image')"
          :image="props.settings.backgroundImage"
          @change="props.saveSettings({ backgroundImage: $event })"
        />
        <slot name="appearance-settings" v-bind="props" />
      </template>
    </Workspace>
  </main>
</template>

<style scoped>
.workspace-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.workspace-heading img {
  display: block;
  object-fit: contain;
  max-inline-size: 28vw;
}

.workspace-heading h1 {
  margin: 0;
  min-inline-size: 0;
  overflow-wrap: anywhere;
}

.workspace-logo {
  flex: none;
  position: relative;
  padding: 0;
  border: 0;
  color: inherit;
  background: transparent;
  cursor: pointer;
}

.workspace-logo:focus-visible {
  outline: 2px solid currentColor;
  outline-offset: 2px;
}

.logo-version {
  position: absolute;
  z-index: 20;
  inset-block-start: 100%;
  inset-inline-end: 0;
  inline-size: max-content;
  padding: 0.25rem 0.5rem;
  color: #fff;
  background: #000;
  font: normal 0.75rem/1.3 system-ui, sans-serif;
  visibility: hidden;
  pointer-events: none;
}

.workspace-logo[data-dismissed="false"]:focus-visible .logo-version,
.workspace-logo[data-dismissed="false"][data-hovered="true"] .logo-version,
.workspace-logo[data-pinned="true"] .logo-version {
  visibility: visible;
}

</style>
