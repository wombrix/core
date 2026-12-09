<script setup>
import { computed, nextTick, onMounted, ref, useId } from 'vue'
import ApiTable from './ApiTable.vue'
import BrixColors from './BrixColors.vue'
import WorkspaceImage from './WorkspaceImage.vue'
import EmbeddedApplication from './EmbeddedApplication.vue'
import LinkCollection from './LinkCollection.vue'
import MarkdownBrix from './MarkdownBrix.vue'
import WorkspaceTabs from './WorkspaceTabs.vue'
import { imageStyle } from './imageStyle.js'
import { defaultWorkspaceTheme, themeStyles } from './workspaceTheme.js'

const workspace = ref(null)
const busy = ref(true)
const error = ref('')
const editing = ref(false)
const editor = ref(null)
const dirty = ref(false)
const activeId = ref('')
const settingsActive = ref(false)
const titleDraft = ref('')
const workspaceSettings = computed(() => workspace.value?.settings ?? {})
const workspaceTitle = computed(() => workspaceSettings.value.title ?? 'WomBrix')
const tabAction = ref('')
const tabIdPrefix = useId()
const activeIndex = computed(() => workspace.value.tabs.findIndex((tab) => tab.id === activeId.value))
const activeTab = computed(() => workspace.value.tabs[activeIndex.value])
const otherTabs = computed(() => workspace.value.tabs.filter((tab) => tab.id !== activeId.value))
let editorButton
const definitions = {
  'link-collection': { title: 'Link-Sammlung', component: LinkCollection, initial: { title: 'Meine Links', links: [] } },
  'embedded-application': { title: 'Eingebettete Anwendung', component: EmbeddedApplication, initial: { title: 'Anwendung', url: '' } },
  'api-table': { title: 'API-Tabelle', component: ApiTable, initial: { title: 'API-Tabelle', source: '' } },
  markdown: { title: 'Text und Markdown', component: MarkdownBrix, initial: { title: 'Notizen', content: '' } },
}

onMounted(async () => {
  try {
    const response = await fetch('/api/workspace')
    if (!response.ok) throw new Error('Workspace unavailable')
    workspace.value = await response.json()
    activeId.value = workspace.value.tabs[0].id
  } catch {
    error.value = 'Der Workspace konnte nicht geladen werden.'
  } finally {
    busy.value = false
  }
})

async function save(tabs, selected = activeId.value, settings = workspace.value.settings) {
  busy.value = true
  error.value = ''
  try {
    const token = document.querySelector('form[action="/logout"] input[name="csrf"]').value
    const response = await fetch('/api/workspace', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
      body: JSON.stringify({ revision: workspace.value.revision, tabs, settings }),
    })
    if (response.status === 409) {
      error.value = 'Der Workspace wurde in einem anderen Fenster geändert. Lade die Seite neu.'
    } else if (response.status === 422) {
      error.value = 'Die Eingaben konnten nicht gespeichert werden. Prüfe die Angaben.'
    } else if (response.ok) {
      workspace.value = await response.json()
      activeId.value = selected
    } else {
      throw new Error('Workspace could not be saved')
    }
  } catch {
    error.value = 'Der Workspace konnte nicht gespeichert werden.'
  } finally {
    busy.value = false
  }
  return error.value === ''
}

function replaceActiveBrix(brix) {
  const tabs = [...workspace.value.tabs]
  tabs[activeIndex.value] = { ...activeTab.value, brix }
  return save(tabs)
}

function selectTab(id) {
  const selected = settingsActive.value ? null : activeId.value
  if (id === selected || !canDiscard()) return

  setEditor(null)
  tabAction.value = ''
  settingsActive.value = id === null
  titleDraft.value = workspaceTitle.value
  if (id !== null) activeId.value = id
}

function saveSettings(patch) {
  return save(workspace.value.tabs, activeId.value, { ...workspaceSettings.value, ...patch })
}

async function saveTitle() {
  const title = titleDraft.value.trim()
  if (title && await saveSettings({ title })) {
    titleDraft.value = workspaceTitle.value
  }
}

async function addTab(title) {
  if (!canDiscard()) return

  const id = crypto.randomUUID()
  const tabs = [...workspace.value.tabs, { id, title, brix: [] }]
  if (await save(tabs, id)) {
    setEditor(null)
    tabAction.value = ''
  }
}

async function renameTab(title) {
  const tabs = [...workspace.value.tabs]
  tabs[activeIndex.value] = { ...activeTab.value, title }
  if (await save(tabs)) tabAction.value = ''
}

function reorderTab(to) {
  const tabs = [...workspace.value.tabs]
  const [tab] = tabs.splice(activeIndex.value, 1)
  tabs.splice(to, 0, tab)
  return save(tabs)
}

async function removeTab(targetId) {
  if (!targetId || !canDiscard()) return

  const source = activeTab.value
  const tabs = otherTabs.value.map((tab) => tab.id === targetId
    ? { ...tab, brix: [...tab.brix, ...source.brix] }
    : tab)
  if (await save(tabs, targetId)) {
    setEditor(null)
    tabAction.value = ''
  }
}

async function moveBrixToTab(index, event) {
  const targetId = event.target.value
  event.target.value = ''
  const brix = [...activeTab.value.brix]
  const [item] = brix.splice(index, 1)
  const movesEditor = editor.value === item.id
  if (movesEditor && !canDiscard()) return

  const tabs = workspace.value.tabs.map((tab) => {
    if (tab.id === activeId.value) return { ...tab, brix }
    if (tab.id === targetId) return { ...tab, brix: [...tab.brix, item] }
    return tab
  })
  if (await save(tabs) && movesEditor) setEditor(null)
}

function add(type) {
  return replaceActiveBrix([...activeTab.value.brix, { id: crypto.randomUUID(), type, config: definitions[type].initial }])
}

function canDiscard() {
  const hasUnsavedTitle = settingsActive.value && titleDraft.value !== workspaceTitle.value
  return (!dirty.value && !hasUnsavedTitle) || window.confirm('Ungespeicherte Eingaben verwerfen?')
}

function setEditor(id, button) {
  editorButton = button
  editor.value = id
  dirty.value = false
  error.value = ''
}

async function openEditor(id, event) {
  if (!canDiscard()) return
  const button = event.currentTarget
  const article = button.closest('article')
  setEditor(id, button)
  await nextTick()
  article.querySelector('form input').focus()
}

function toggleMode() {
  if (editing.value) {
    if (!canDiscard()) return
    setEditor(null)
    tabAction.value = ''
    settingsActive.value = false
  }
  editing.value = !editing.value
}

function updateDirty(id, value) {
  if (editor.value === id) dirty.value = value
}

async function edit(index, config) {
  const brix = [...activeTab.value.brix]
  brix[index] = { ...brix[index], config }
  if (await replaceActiveBrix(brix)) {
    const button = editorButton
    setEditor(null)
    await nextTick()
    button.focus()
  }
}

function setBrixAppearance(index, patch) {
  const brix = [...activeTab.value.brix]
  const item = brix[index]
  brix[index] = { ...item, appearance: { ...item.appearance, ...patch } }
  return replaceActiveBrix(brix)
}

function brixAppearance(appearance = {}) {
  const { background, text, image } = appearance
  return {
    '--tile-background': background,
    '--tile-text': text,
    backgroundImage: imageStyle(image),
  }
}

function resize(index, dimension, value) {
  const brix = [...activeTab.value.brix]
  brix[index] = { ...brix[index], [dimension]: Number(value) }
  return replaceActiveBrix(brix)
}

function move(from, to) {
  const brix = [...activeTab.value.brix]
  const [item] = brix.splice(from, 1)
  brix.splice(to, 0, item)
  return replaceActiveBrix(brix)
}

async function remove(index) {
  const brix = [...activeTab.value.brix]
  const [removed] = brix.splice(index, 1)
  const removesEditor = editor.value === removed.id
  if (removesEditor && !canDiscard()) return
  if (await replaceActiveBrix(brix) && removesEditor) setEditor(null)
}
</script>

<template>
  <h1>{{ workspaceTitle }}</h1>
  <p v-if="error" role="alert">{{ error }}</p>
  <fieldset v-if="workspace" class="workspace-surface" :style="{ ...themeStyles(workspaceSettings.theme), backgroundImage: imageStyle(workspaceSettings.backgroundImage) }" :disabled="busy">
    <legend>Workspace</legend>
    <WorkspaceTabs
      v-model:action="tabAction"
      :tabs="workspace.tabs"
      :active-index="activeIndex"
      :other-tabs="otherTabs"
      :editing="editing"
      :settings-active="settingsActive"
      :id-prefix="tabIdPrefix"
      @select="selectTab"
      @add="addTab"
      @rename="renameTab"
      @move="reorderTab"
      @remove="removeTab"
    />
    <header>
      <button type="button" @click="toggleMode">{{ editing ? 'Fertig' : 'Workspace bearbeiten' }}</button>
      <details v-if="editing && !settingsActive">
        <summary>Brix hinzufügen</summary>
        <div aria-label="Brix-Katalog">
          <button v-for="(definition, type) in definitions" :key="type" type="button" @click="add(type)">
            {{ definition.title }} hinzufügen
          </button>
        </div>
      </details>
    </header>
    <section
      v-for="(tab, tabIndex) in workspace.tabs"
      :id="tabIdPrefix + '-panel-' + tabIndex"
      :key="tab.id"
      role="tabpanel"
      :aria-labelledby="tabIdPrefix + '-tab-' + tabIndex"
      :hidden="settingsActive || tabIndex !== activeIndex"
      tabindex="0"
    >
      <div v-if="!settingsActive && tabIndex === activeIndex" class="workspace-grid">
        <article
          v-for="(brix, index) in tab.brix"
          :key="brix.id"
          :style="{ ...brixAppearance(brix.appearance), gridColumn: 'span ' + (brix.width ?? 1), gridRow: 'span ' + (brix.height ?? 1) }"
        >
          <component
            :is="definitions[brix.type].component"
            :config="brix.config"
            :editing="editor === brix.id"
            @change="edit(index, $event)"
            @dirty="updateDirty(brix.id, $event)"
          />
          <div v-if="editing">
            <button
              type="button"
              :disabled="editor === brix.id"
              :aria-expanded="editor === brix.id"
              @click="openEditor(brix.id, $event)"
            >Bearbeiten</button>
              <details>
                <summary>Kachelgestaltung</summary>
                <BrixColors
                  :appearance="brix.appearance ?? {}"
                  :theme="{ ...defaultWorkspaceTheme, ...workspaceSettings.theme }"
                  @change="setBrixAppearance(index, $event)"
                />
                <WorkspaceImage
                  label="Kachelhintergrundbild"
                  :image="brix.appearance?.image"
                  @change="setBrixAppearance(index, { image: $event })"
                />
              </details>
            <label>
              Breite
              <select aria-label="Brix-Größe" :value="brix.width ?? 1" @change="resize(index, 'width', $event.target.value)">
                <option value="1">Einspaltig</option>
                <option value="2">Zweispaltig</option>
              </select>
            </label>
            <label>
              Höhe
              <select aria-label="Brix-Höhe" :value="brix.height ?? 1" @change="resize(index, 'height', $event.target.value)">
                <option value="1">Kompakt</option>
                <option value="2">Hoch</option>
              </select>
            </label>
            <button type="button" :disabled="index === 0" @click="move(index, index - 1)">Nach oben</button>
            <button type="button" :disabled="index === tab.brix.length - 1" @click="move(index, index + 1)">Nach unten</button>
            <label v-if="otherTabs.length">
              Tab wechseln
              <select aria-label="Brix in Tab verschieben" @change="moveBrixToTab(index, $event)">
                <option value="" disabled selected>Zieltab wählen</option>
                <option v-for="other in otherTabs" :key="other.id" :value="other.id">{{ other.title }}</option>
              </select>
            </label>
            <button type="button" @click="remove(index)">Brix entfernen</button>
          </div>
        </article>
      </div>
    </section>
    <section
      v-if="editing"
      :id="tabIdPrefix + '-settings-panel'"
      role="tabpanel"
      :aria-labelledby="tabIdPrefix + '-settings-tab'"
      :hidden="!settingsActive"
      tabindex="0"
    >
      <template v-if="settingsActive">
        <form aria-label="Workspace-Titel" @submit.prevent="saveTitle">
          <label>
            Workspace-Titel
            <input v-model="titleDraft" name="workspace-title" required>
          </label>
          <button type="submit" :disabled="!titleDraft.trim()">Titel speichern</button>
        </form>
        <slot name="appearance-settings" :settings="workspaceSettings" :save-settings="saveSettings" :busy="busy" />
      </template>
    </section>
  </fieldset>
</template>

<style scoped>
.workspace-surface {
  background-color: var(--workspace-background);
  background-size: cover;
  background-position: center;
  min-inline-size: 0;
}

article :deep(a) {
  color: inherit;
}

.workspace-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  grid-auto-rows: minmax(9rem, auto);
  gap: 1rem;
  margin-top: 1rem;
}

article {
  background-color: var(--tile-background, var(--brix-background));
  color: var(--tile-text, var(--brix-text));
  background-size: cover;
  background-position: center;
  border: 1px solid #8a94a5;
  border-radius: 0.5rem;
  padding: 0.75rem;
  min-width: 0;
  overflow-wrap: anywhere;
}
</style>
