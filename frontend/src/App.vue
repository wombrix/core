<script>
import WorkspaceColors from './WorkspaceColors.vue'
import { defaultWorkspaceTheme } from './workspaceTheme.js'
import Workspace from './Workspace.vue'

export default {
  components: { Workspace, WorkspaceColors },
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
        <slot name="appearance-settings" v-bind="props" />
      </template>
    </Workspace>
  </main>
  <footer>Version {{ version }}</footer>
</template>
