<script>
import { nextTick, ref, watch } from 'vue'
import IconButton from './IconButton.vue'

export default {
  components: { IconButton },
  props: ['tabs', 'activeIndex', 'otherTabs', 'editing', 'settingsActive', 'action', 'idPrefix'],
  emits: ['select', 'move', 'add', 'rename', 'remove', 'update:action'],
  setup(props, { emit }) {
    const tablist = ref(null)
    const formControl = ref(null)
    const title = ref('')
    const target = ref('')

    function focusActiveTab() {
      tablist.value.querySelector('[aria-selected="true"]').focus()
    }

    watch([() => props.activeIndex, () => props.settingsActive ? null : props.tabs[props.activeIndex].id], focusActiveTab, { flush: 'post' })
    watch(() => props.action, (action) => {
      if (!action) focusActiveTab()
    }, { flush: 'post' })

    function navigate(event, index) {
      const ids = props.tabs.map((tab) => tab.id)
      if (props.editing) ids.push(null)
      const count = ids.length
      const destinations = new Map([
        ['ArrowLeft', (index + count - 1) % count],
        ['ArrowRight', (index + 1) % count],
        ['Home', 0],
        ['End', count - 1],
      ])
      if (!destinations.has(event.key)) return

      event.preventDefault()
      emit('select', ids[destinations.get(event.key)])
    }

    async function openForm(action) {
      title.value = action === 'rename' ? props.tabs[props.activeIndex].title : ''
      target.value = ''
      emit('update:action', action)
      await nextTick()
      formControl.value.focus()
    }

    function submitName() {
      const value = title.value.trim()
      if (value) emit(props.action, value)
    }

    function requestRemoval() {
      if (props.tabs[props.activeIndex].brix.length) {
        return openForm('remove')
      }
      emit('remove', props.otherTabs[0].id)
    }

    return { tablist, formControl, title, target, navigate, openForm, submitName, requestRemoval }
  },
}
</script>

<template>
  <div ref="tablist" class="workspace-tabs compact-icons" role="tablist" aria-label="Workspace-Tabs">
    <button
      v-for="(tab, index) in tabs"
      :id="idPrefix + '-tab-' + index"
      :key="tab.id"
      type="button"
      role="tab"
      :aria-selected="!settingsActive && activeIndex === index"
      :aria-controls="idPrefix + '-panel-' + index"
      :tabindex="!settingsActive && activeIndex === index ? 0 : -1"
      @click="$emit('select', tab.id)"
      @keydown="navigate($event, index)"
    >{{ tab.title }}</button>
    <IconButton
      v-if="editing"
      icon="settings"
      label="Workspace-Einstellungen"
      :id="idPrefix + '-settings-tab'"
      class="settings-tab"
      type="button"
      role="tab"
      :aria-selected="settingsActive"
      :aria-controls="idPrefix + '-settings-panel'"
      :tabindex="settingsActive ? 0 : -1"
      @click="$emit('select', null)"
      @keydown="navigate($event, tabs.length)"
    />
  </div>

  <div v-if="editing && !settingsActive" class="workspace-tab-actions compact-icons" role="group" aria-label="Tabs verwalten">
    <IconButton icon="plus" label="Tab hinzufügen" @click="openForm('add')" />
    <IconButton icon="edit" label="Tab umbenennen" @click="openForm('rename')" />
    <IconButton icon="left" label="Tab nach links verschieben" :disabled="activeIndex === 0" @click="$emit('move', activeIndex - 1)" />
    <IconButton icon="right" label="Tab nach rechts verschieben" :disabled="activeIndex === tabs.length - 1" @click="$emit('move', activeIndex + 1)" />
    <IconButton icon="remove" label="Tab entfernen" :disabled="tabs.length === 1" @click="requestRemoval" />
  </div>

  <form
    class="compact-icons"
    v-if="action === 'add' || action === 'rename'"
    :aria-label="action === 'add' ? 'Tab hinzufügen' : 'Tab umbenennen'"
    @submit.prevent="submitName"
  >
    <label>
      Tabname
      <input ref="formControl" v-model="title" name="tab-title" required>
    </label>
    <IconButton icon="save" label="Tabnamen speichern" type="submit" :disabled="!title.trim()" />
    <IconButton icon="cancel" label="Abbrechen" @click="$emit('update:action', '')" />
  </form>

  <form class="compact-icons" v-else-if="action === 'remove'" aria-label="Brix übernehmen" @submit.prevent="$emit('remove', target)">
    <label>
      Brix vor dem Entfernen in diesen Tab verschieben
      <select ref="formControl" v-model="target" name="target-tab" required>
        <option value="" disabled>Zieltab wählen</option>
        <option v-for="tab in otherTabs" :key="tab.id" :value="tab.id">{{ tab.title }}</option>
      </select>
    </label>
    <IconButton icon="remove" label="Brix verschieben und Tab entfernen" type="submit" :disabled="!target" />
    <IconButton icon="cancel" label="Abbrechen" @click="$emit('update:action', '')" />
  </form>
</template>

<style scoped>
.workspace-tabs,
.workspace-tab-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.375rem;
  margin-bottom: 0.75rem;
}

[role="tab"] {
  border: 0;
  border-bottom: 0.1875rem solid transparent;
  background: transparent;
  color: inherit;
  font: inherit;
  padding: 0.4rem 0.65rem;
}

.settings-tab {
  margin-inline-start: auto;
  border-inline-start: 1px solid currentColor;
}

[aria-selected="true"] {
  border-bottom-color: currentColor;
  font-weight: 600;
}
</style>
