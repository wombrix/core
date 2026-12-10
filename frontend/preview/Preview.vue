<script setup>
import { computed, ref } from 'vue'
import Workspace from '../src/Workspace.vue'
import WorkspaceColors from '../src/WorkspaceColors.vue'
import WorkspaceImage from '../src/WorkspaceImage.vue'
import { t } from '../src/i18n.js'
import logo from '../src/assets/logo.png'
import { previewRequest } from './sampleWorkspace.js'

const palettes = {
  a: { background: '#f5f7fb', tileBackground: '#ffffff', tileText: '#182433' },
  b: { background: '#f5f1e9', tileBackground: '#fffcf6', tileText: '#173a39' },
}
const variant = ref(readVariant())
const palette = computed(() => palettes[variant.value])
const signedIn = ref(true)
const request = previewRequest()
let nextId = 0

function createId() {
  // The LAN preview runs on HTTP, where randomUUID is unavailable.
  return 'preview-' + ++nextId
}

function readVariant() {
  return new URLSearchParams(location.search).get('variant') === 'b' ? 'b' : 'a'
}

function selectVariant(value) {
  const url = new URL(location.href)
  url.searchParams.set('variant', value)
  history.replaceState(null, '', url)
  variant.value = value
}
</script>

<template>
  <div
    class="design-preview"
    :data-variant="variant"
    :style="{ '--surface': palette.background, '--panel': palette.tileBackground, '--ink': palette.tileText }"
  >
    <div class="comparison-bar" :aria-label="t('preview.comparison')" role="group">
      <span>{{ t('preview.comparison') }}</span>
      <button type="button" :aria-pressed="variant === 'a'" @click="selectVariant('a')">A</button>
      <button type="button" :aria-pressed="variant === 'b'" @click="selectVariant('b')">B</button>
    </div>

    <main v-if="signedIn">
      <Workspace :request="request" :create-id="createId" initial-tab-id="team-neusta" toolbar-target="#preview-actions" :theme-defaults="palette" sample>
        <template #heading="{ title, headingId }">
          <div class="preview-heading">
            <img :src="logo" alt="WomBrix" width="48" height="48">
            <h1 :id="headingId">{{ title }}</h1>
            <div id="preview-actions"></div>
          </div>
        </template>

        <template #account-actions>
          <form action="/logout" @submit.prevent="signedIn = false">
            <input type="hidden" name="csrf" value="preview">
            <button type="submit" class="preview-logout">{{ t('auth.logout') }}</button>
          </form>
        </template>

        <template #appearance-settings="{ settings, saveSettings }">
          <WorkspaceColors :theme="settings.theme ?? palette" :theme-defaults="palette" @change="saveSettings({ theme: $event })" />
          <WorkspaceImage :label="t('workspace.image')" :image="settings.backgroundImage" @change="saveSettings({ backgroundImage: $event })" />
        </template>
      </Workspace>
    </main>

    <main v-else class="preview-ended">
      <h1>{{ t('preview.loggedOut') }}</h1>
      <button type="button" @click="signedIn = true">{{ t('preview.resume') }}</button>
    </main>
  </div>
</template>
