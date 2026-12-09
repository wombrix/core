<script setup>
import { computed, nextTick, onMounted, ref, useId } from 'vue'
import ApiTable from './ApiTable.vue'
import BrixColors from './BrixColors.vue'
import WorkspaceImage from './WorkspaceImage.vue'
import EmbeddedApplication from './EmbeddedApplication.vue'
import IconButton from './IconButton.vue'
import LinkCollection from './LinkCollection.vue'
import MarkdownBrix from './MarkdownBrix.vue'
import WorkspaceColumns from './WorkspaceColumns.vue'
import WorkspaceTabs from './WorkspaceTabs.vue'
import WorkspaceTransfer from './WorkspaceTransfer.vue'
import { imageStyle } from './imageStyle.js'
import { defaultWorkspaceTheme, themeStyles } from './workspaceTheme.js'

const workspace = ref(null)
const busy = ref(true)
const error = ref('')
const transferNotice = ref('')
const editing = ref(false)
const editor = ref(null)
const dirty = ref(false)
const activeId = ref('')
const settingsActive = ref(false)
const titleDraft = ref('')
const workspaceSettings = computed(() => workspace.value?.settings ?? {})
const workspaceTitle = computed(() => workspaceSettings.value.title ?? 'WomBrix')
const tabAction = ref('')
const catalogOpen = ref(false)
const tabIdPrefix = useId()
const activeIndex = computed(() => workspace.value.tabs.findIndex((tab) => tab.id === activeId.value))
const activeTab = computed(() => workspace.value.tabs[activeIndex.value])
const activeColumns = computed(() => activeTab.value.columns ?? 2)
const activeGrid = computed(() => {
  const columns = activeColumns.value
  const totalWidth = activeTab.value.brix.reduce((sum, item) => sum + (item.width ?? 1), 0)
  // The grid width accounts for every column. CSS tracks are only needed where Brix can be placed.
  return { '--column-count': columns, '--track-count': Math.min(columns, Math.max(1, totalWidth)) }
})
const otherTabs = computed(() => workspace.value.tabs.filter((tab) => tab.id !== activeId.value))
let editorButton
const collapseOverrides = ref(new Map())
const maximized = ref(null)
let maximizeButton

function isCollapsed(brix) {
  return collapseOverrides.value.get(brix.id) ?? brix.collapsedByDefault ?? false
}

function toggleCollapsed(brix) {
  collapseOverrides.value.set(brix.id, !isCollapsed(brix))
}

function restoreMaximized() {
  if (maximized.value === null) return
  maximized.value = null
  maximizeButton.focus()
}

function toggleMaximized(id, event) {
  if (maximized.value === id) {
    restoreMaximized()
    return
  }
  collapseOverrides.value.set(id, false)
  maximizeButton = event.currentTarget
  maximized.value = id
  maximizeButton.focus()
}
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

function csrfHeaders() {
  const token = document.querySelector('form[action="/logout"] input[name="csrf"]').value
  return { 'Content-Type': 'application/json', 'X-CSRF-Token': token }
}

async function importWorkspace(archive) {
  busy.value = true
  error.value = ''
  transferNotice.value = ''
  const body = new FormData()
  body.set('archive', archive)
  body.set('revision', workspace.value.revision)

  try {
    const response = await fetch('/api/workspace/import', {
      method: 'POST',
      headers: { 'X-CSRF-Token': csrfHeaders()['X-CSRF-Token'] },
      body,
    })
    if (response.status === 409) {
      error.value = 'Der Workspace wurde in einem anderen Fenster geändert. Lade die Seite neu.'
    } else if (response.status === 422) {
      error.value = 'Das ZIP-Paket ist ungültig oder unvollständig. Der bisherige Workspace bleibt erhalten.'
    } else if (response.ok) {
      const imported = await response.json()
      setEditor(null)
      workspace.value = imported
      activeId.value = imported.tabs[0].id
      maximized.value = null
      collapseOverrides.value.clear()
      tabAction.value = ''
      catalogOpen.value = false
      settingsActive.value = false
      editing.value = false
      transferNotice.value = 'Workspace importiert.'
    } else {
      throw new Error('Workspace import failed')
    }
  } catch {
    error.value = 'Der Import konnte nicht abgeschlossen werden.'
  } finally {
    busy.value = false
  }
}

async function changeFramePermission(id, action, origin) {
  busy.value = true
  error.value = ''
  let result = null
  try {
    const response = await fetch('/api/workspace/frame', {
      method: 'POST',
      headers: csrfHeaders(),
      body: JSON.stringify({ id, action, origin }),
    })
    if (!response.ok) throw new Error('Frame permission could not be changed')
    result = await response.json()
    if (action !== 'once') {
      const tab = result.tabs.find(({ id }) => id === activeId.value) ?? result.tabs[0]
      if (editor.value !== null && (tab.id !== activeId.value || !tab.brix.some(({ id }) => id === editor.value))) {
        setEditor(null)
      }
      activeId.value = tab.id
      workspace.value = result
    }
  } catch {
    error.value = 'Die iFrame-Freigabe konnte nicht geändert werden. Lade den Workspace neu.'
  } finally {
    busy.value = false
  }
  return result
}

async function save(tabs, selected = activeId.value, settings = workspace.value.settings) {
  busy.value = true
  error.value = ''
  try {
    const response = await fetch('/api/workspace', {
      method: 'PUT',
      headers: csrfHeaders(),
      body: JSON.stringify({ revision: workspace.value.revision, tabs, settings }),
    })
    if (response.status === 409) {
      error.value = 'Der Workspace wurde in einem anderen Fenster geändert. Lade die Seite neu.'
    } else if (response.status === 422) {
      const failure = await response.json()
      error.value = failure.error === 'iframe_blocked'
        ? 'Die Instanzrichtlinie sperrt die Adresse dieser Einbettung.'
        : 'Die Eingaben konnten nicht gespeichert werden. Prüfe die Angaben.'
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

function updateColumns(columns) {
  const tabs = [...workspace.value.tabs]
  tabs[activeIndex.value] = { ...activeTab.value, columns }
  return save(tabs)
}

function selectTab(id) {
  const selected = settingsActive.value ? null : activeId.value
  if (id === selected || !canDiscard()) return

  setEditor(null)
  tabAction.value = ''
  catalogOpen.value = false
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
  if (!await save(tabs)) return
  if (movesEditor) setEditor(null)
  if (maximized.value === item.id) restoreMaximized()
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
    catalogOpen.value = false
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

function updateLayout(index, key, value) {
  const brix = [...activeTab.value.brix]
  brix[index] = { ...brix[index], [key]: value }
  return replaceActiveBrix(brix)
}

function saveStartupCollapse(index, checked) {
  const item = activeTab.value.brix[index]
  collapseOverrides.value.set(item.id, isCollapsed(item))
  return updateLayout(index, 'collapsedByDefault', checked)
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
  if (!await replaceActiveBrix(brix)) return
  if (removesEditor) setEditor(null)
  collapseOverrides.value.delete(removed.id)
  if (maximized.value === removed.id) restoreMaximized()
}
</script>

<template>
  <slot name="heading" :title="workspaceTitle"><h1>{{ workspaceTitle }}</h1></slot>
  <p v-if="error" role="alert">{{ error }}</p>
  <p v-if="transferNotice" role="status">{{ transferNotice }}</p>
  <fieldset v-if="workspace" class="workspace-surface" :style="{ ...themeStyles(workspaceSettings.theme), backgroundImage: imageStyle(workspaceSettings.backgroundImage) }" :disabled="busy" @keydown.esc="restoreMaximized">
    <legend>Workspace</legend>
    <nav :inert.attr="maximized !== null ? '' : null" aria-label="Workspace-Navigation">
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
    </nav>
    <header class="workspace-actions compact-icons" :inert.attr="maximized !== null ? '' : null">
      <IconButton
        :icon="editing ? 'done' : 'edit'"
        :label="editing ? 'Fertig' : 'Workspace bearbeiten'"
        @click="toggleMode"
      />
      <WorkspaceColumns v-if="editing && !settingsActive" :key="activeId" :columns="activeColumns" @save="updateColumns" />
      <div v-if="editing && !settingsActive" class="compact-icons brix-catalog">
        <IconButton icon="plus" label="Brix hinzufügen" :aria-expanded="catalogOpen" @click="catalogOpen = !catalogOpen" />
        <div v-show="catalogOpen" aria-label="Brix-Katalog">
          <div v-for="(definition, type) in definitions" :key="type" class="brix-catalog-item">
            <IconButton icon="plus" :label="definition.title + ' hinzufügen'" @click="add(type)" />
            <span>{{ definition.title }}</span>
          </div>
        </div>
      </div>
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
      <div v-if="!settingsActive && tabIndex === activeIndex" class="workspace-grid" :style="activeGrid">
        <article
          v-for="(brix, index) in tab.brix"
          :key="brix.id"
          :style="{ gridColumn: 'span ' + Math.min(brix.width ?? 1, activeColumns), gridRow: 'span ' + (isCollapsed(brix) ? 1 : (brix.rowSpan ?? 1)) }"
          :class="{ 'brix-expanded': !isCollapsed(brix), 'brix-tall': brix.height === 2 }"
          :inert.attr="maximized !== null && maximized !== brix.id ? '' : null"
        >
          <div class="brix-panel" :style="brixAppearance(brix.appearance)" :class="{ 'brix-maximized': maximized === brix.id, 'brix-collapsed': isCollapsed(brix) }">
            <div class="brix-actions compact-icons" aria-label="Kachelaktionen" role="group">
              <h2 v-if="isCollapsed(brix)" class="brix-collapsed-title">{{ brix.config.title }}</h2>
              <IconButton
                :icon="maximized === brix.id ? 'restore' : 'maximize'"
                :label="maximized === brix.id ? 'Normale Brix-Größe wiederherstellen' : 'Brix maximieren'"
                @click="toggleMaximized(brix.id, $event)"
              />
              <IconButton
                v-if="maximized !== brix.id"
                :icon="isCollapsed(brix) ? 'expand' : 'collapse'"
                :label="isCollapsed(brix) ? 'Brix ausklappen' : 'Brix einklappen'"
                :aria-expanded="!isCollapsed(brix)"
                @click="toggleCollapsed(brix)"
              />
              <template v-if="editing && !isCollapsed(brix)">
                <IconButton
                  icon="edit"
                  label="Brix bearbeiten"
                  :disabled="editor === brix.id"
                  :aria-expanded="editor === brix.id"
                  @click="openEditor(brix.id, $event)"
                />
                <IconButton icon="up" label="Brix nach oben verschieben" :disabled="index === 0" @click="move(index, index - 1)" />
                <IconButton icon="down" label="Brix nach unten verschieben" :disabled="index === tab.brix.length - 1" @click="move(index, index + 1)" />
                <IconButton icon="remove" label="Brix entfernen" @click="remove(index)" />
              </template>
            </div>
            <div v-show="!isCollapsed(brix)">
              <component
                :is="definitions[brix.type].component"
                :config="brix.config"
                v-bind="brix.type === 'embedded-application' ? { changePermission: (action, origin) => changeFramePermission(brix.id, action, origin) } : {}"
                :editing="editor === brix.id"
                @change="edit(index, $event)"
                @dirty="updateDirty(brix.id, $event)"
              >
                <template v-if="editing" #settings>
                  <details>
                    <summary>Kacheleinstellungen</summary>
                    <WorkspaceColumns
                      :columns="Math.min(brix.width ?? 1, activeColumns)"
                      :max="activeColumns"
                      label="Breite in Spalten"
                      name="width"
                      form-label="Brix-Breite"
                      save-label="Breite speichern"
                      @save="updateLayout(index, 'width', $event)"
                    />
                    <WorkspaceColumns
                      :columns="brix.rowSpan ?? 1"
                      label="Höhe in Rasterzeilen"
                      name="rowSpan"
                      form-label="Brix-Rasterhöhe"
                      save-label="Rasterhöhe speichern"
                      @save="updateLayout(index, 'rowSpan', $event)"
                    />
                    <label>
                      Inhaltshöhe
                      <select aria-label="Brix-Höhe" :value="brix.height ?? 1" @change="updateLayout(index, 'height', Number($event.target.value))">
                        <option value="1">Kompakt</option>
                        <option value="2">Hoch</option>
                      </select>
                    </label>
                    <label>
                      <input name="collapsedByDefault" type="checkbox" :checked="brix.collapsedByDefault" @change="saveStartupCollapse(index, $event.target.checked)">
                      Standardmäßig eingeklappt
                    </label>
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
                  <label v-if="otherTabs.length">
                    Tab wechseln
                    <select aria-label="Brix in Tab verschieben" @change="moveBrixToTab(index, $event)">
                      <option value="" disabled selected>Zieltab wählen</option>
                      <option v-for="other in otherTabs" :key="other.id" :value="other.id">{{ other.title }}</option>
                    </select>
                  </label>
                </template>
              </component>
            </div>
          </div>
        </article>
      </div>
    </section>
    <section
      v-if="editing"
      :id="tabIdPrefix + '-settings-panel'"
      role="tabpanel"
      class="compact-icons"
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
          <IconButton icon="save" label="Titel speichern" type="submit" :disabled="!titleDraft.trim()" />
        </form>
        <slot name="appearance-settings" :settings="workspaceSettings" :save-settings="saveSettings" :busy="busy" />
        <WorkspaceTransfer :title="workspaceTitle" @import="importWorkspace" />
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

.workspace-surface > nav,
.workspace-surface > header,
.workspace-surface > legend,
.workspace-surface > [id$='-settings-panel'] {
  background-color: Canvas;
  color: CanvasText;
}

article :deep(a) {
  color: inherit;
}

[role='tabpanel'] {
  overflow-x: auto;
}

.brix-actions {
  display: flex;
  flex-wrap: nowrap;
  justify-content: flex-end;
  gap: 0.25rem;
  align-items: center;
}

.brix-actions,
.brix-panel :deep(.brix-editor) {
  background: #fff;
  color: #000;
  color-scheme: light;
  padding: 0.375rem;
}

.brix-actions {
  border-radius: 0.45rem 0.45rem 0 0;
}

.brix-panel :deep(.brix-editor fieldset) {
  min-inline-size: 0;
}

.brix-panel :deep(.brix-editor input:not([type=color])),
.brix-panel :deep(.brix-editor select) {
  box-sizing: border-box;
  max-inline-size: 100%;
}

.brix-panel :deep(.brix-content) {
  padding: 0.75rem;
}

.brix-panel :deep(.brix-editor > form:first-child) {
  margin-block-end: 0.375rem;
}

.brix-catalog-item {
  display: flex;
  align-items: center;
  gap: 0.375rem;
}

.brix-catalog-item + .brix-catalog-item {
  margin-block-start: 0.25rem;
}

@media (pointer: coarse) {
  .workspace-grid:has(.brix-actions [aria-label="Brix bearbeiten"]) {
    --column-min: 19rem;
  }
}

.brix-collapsed-title {
  min-inline-size: 0;
  margin: 0 auto 0 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

header {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  gap: 0.75rem;
}

.workspace-grid {
  --column-min: 14rem;
  --grid-gap: 1rem;
  --total-gap: calc((var(--column-count) - 1) * var(--grid-gap));
  --minimum-width: calc(var(--column-count) * var(--column-min) + var(--total-gap));
  --column-width: max(var(--column-min), calc((100% - var(--total-gap)) / var(--column-count)));
  display: grid;
  inline-size: max(100%, var(--minimum-width));
  grid-template-columns: repeat(var(--track-count), var(--column-width));
  grid-auto-rows: auto;
  gap: var(--grid-gap);
  margin-top: 1rem;
}

article {
  min-width: 0;
}

.brix-expanded {
  min-block-size: 9rem;
}

.brix-expanded.brix-tall {
  min-block-size: calc(18rem + var(--grid-gap));
}

.brix-panel {
  box-sizing: border-box;
  min-block-size: 100%;
  background-color: var(--tile-background, var(--brix-background));
  color: var(--tile-text, var(--brix-text));
  background-size: cover;
  background-position: center;
  border: 1px solid #8a94a5;
  border-radius: 0.5rem;
  min-width: 0;
  overflow-wrap: anywhere;
}
.brix-collapsed {
  min-block-size: auto;
}

.brix-maximized {
  position: fixed;
  inset: 0;
  z-index: 10;
  overflow: auto;
  border-radius: 0;
}
</style>
