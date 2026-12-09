<script>
import WorkspaceImage from './WorkspaceImage.vue'
import WorkspaceColors from './WorkspaceColors.vue'
import { defaultWorkspaceTheme } from './workspaceTheme.js'
import Workspace from './Workspace.vue'

export default {
  components: { Workspace, WorkspaceColors, WorkspaceImage },
  setup() {
    return { defaultWorkspaceTheme }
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
  <footer>Version {{ version }}</footer>
</template>
