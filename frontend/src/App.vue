<script>
import logoUrl from './assets/logo.png'
import WorkspaceImage from './WorkspaceImage.vue'
import WorkspaceColors from './WorkspaceColors.vue'
import { defaultWorkspaceTheme } from './workspaceTheme.js'
import Workspace from './Workspace.vue'

export default {
  components: { Workspace, WorkspaceColors, WorkspaceImage },
  setup() {
    return { defaultWorkspaceTheme, logoUrl }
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
    <Workspace>
      <template #heading="{ title }">
        <header class="workspace-heading">
          <h1>{{ title }}</h1>
          <img :src="logoUrl" alt="WomBrix" width="72" height="72">
        </header>
        <p class="workspace-version">WomBrix {{ version }}</p>
      </template>
      <template #appearance-settings="props">
        <WorkspaceColors
          :theme="props.settings.theme ?? defaultWorkspaceTheme"
          @change="props.saveSettings({ theme: $event })"
        />
        <WorkspaceImage
          label="Workspace-Hintergrundbild"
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
  flex: none;
  object-fit: contain;
  max-inline-size: 28vw;
}

.workspace-heading h1,
.workspace-version {
  margin: 0;
}

.workspace-heading h1 {
  min-inline-size: 0;
  overflow-wrap: anywhere;
}

.workspace-version {
  font-size: 0.875rem;
}
</style>
