<script>
export default {
  props: {
    request: { type: Function, default: (...args) => fetch(...args) },
    initialTabId: String,
    toolbarTarget: String,
    sample: Boolean,
    createId: { type: Function, default: () => crypto.randomUUID() },
    designOverride: String,
  },
}
</script>

<script setup>
import { applyLanguage, clearValidity, language, languageOptions, localizeValidity, t } from './i18n.js'
import { computed, nextTick, onMounted, provide, ref, useId, watch } from 'vue'
import { pendingEdits } from './usePendingEdit.js'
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
import BrixPanel from './BrixPanel.vue'
import WorkspaceColors from './WorkspaceColors.vue'
import SettingsActions from './SettingsActions.vue'
import SettingsCard from './SettingsCard.vue'
import { resolveDesign, workspaceDesigns } from './workspaceDesigns.js'
import { themeStyles } from './workspaceTheme.js'

const props = defineProps()

const pending = new Set()
provide(pendingEdits, pending)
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
const languageDraft = ref(language.value)
const workspaceSettings = computed(() => workspace.value?.settings ?? {})
watch(() => workspaceSettings.value.locale, (locale) => {
  applyLanguage(locale)
  languageDraft.value = language.value
}, { flush: 'sync' })
const activeDesign = computed(() => resolveDesign(props.designOverride ?? workspaceSettings.value.design))
const designTheme = computed(() => workspaceDesigns[activeDesign.value].theme)
const workspaceTheme = computed(() => ({ ...designTheme.value, ...workspaceSettings.value.theme }))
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
  'link-collection': { title: 'brix.links', add: 'brix.linksAdd', component: LinkCollection, initial: { title: 'brix.linksInitial', links: [] } },
  'embedded-application': { title: 'brix.frame', add: 'brix.frameAdd', component: EmbeddedApplication, initial: { title: 'brix.frameInitial', url: '' } },
  'api-table': { title: 'brix.api', add: 'brix.apiAdd', component: ApiTable, initial: { title: 'brix.api', source: '' } },
  markdown: { title: 'brix.markdown', add: 'brix.markdownAdd', component: MarkdownBrix, initial: { title: 'brix.markdownInitial', content: '' } },
}

onMounted(async () => {
  try {
    const response = await props.request('/api/workspace')
    if (!response.ok) throw new Error('Workspace unavailable')
    workspace.value = await response.json()
    activeId.value = workspace.value.tabs.find(({ id }) => id === props.initialTabId)?.id ?? workspace.value.tabs[0].id
  } catch {
    error.value = 'workspace.loadFailed'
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
    const response = await props.request('/api/workspace/import', {
      method: 'POST',
      headers: { 'X-CSRF-Token': csrfHeaders()['X-CSRF-Token'] },
      body,
    })
    if (response.status === 409) {
      error.value = 'workspace.conflict'
    } else if (response.status === 422) {
      error.value = 'transfer.invalid'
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
      transferNotice.value = 'transfer.imported'
    } else {
      throw new Error('Workspace import failed')
    }
  } catch {
    error.value = 'transfer.failed'
  } finally {
    busy.value = false
  }
}

async function changeFramePermission(id, action, origin) {
  busy.value = true
  error.value = ''
  let result = null
  try {
    const response = await props.request('/api/workspace/frame', {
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
    error.value = 'frame.changeFailed'
  } finally {
    busy.value = false
  }
  return result
}

async function save(tabs, selected = activeId.value, settings = workspace.value.settings) {
  busy.value = true
  error.value = ''
  try {
    const response = await props.request('/api/workspace', {
      method: 'PUT',
      headers: csrfHeaders(),
      body: JSON.stringify({ revision: workspace.value.revision, tabs, settings }),
    })
    if (response.status === 409) {
      error.value = 'workspace.conflict'
    } else if (response.status === 422) {
      const failure = await response.json()
      error.value = failure.error === 'iframe_blocked'
        ? 'frame.blockedSave'
        : 'workspace.invalid'
    } else if (response.ok) {
      workspace.value = await response.json()
      activeId.value = selected
    } else {
      throw new Error('Workspace could not be saved')
    }
  } catch {
    error.value = 'workspace.saveFailed'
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
  if (id === selected || !canLeave()) return

  setEditor(null)
  tabAction.value = ''
  catalogOpen.value = false
  settingsActive.value = id === null
  resetUser()
  if (id !== null) activeId.value = id
}

function saveSettings(patch) {
  return save(workspace.value.tabs, activeId.value, { ...workspaceSettings.value, ...patch })
}

const userSaved = ref(false)
const userDirty = computed(() => titleDraft.value !== workspaceTitle.value || languageDraft.value !== language.value)

function resetUser() {
  titleDraft.value = workspaceTitle.value
  languageDraft.value = language.value
  userSaved.value = false
}

async function saveUser() {
  const title = titleDraft.value.trim()
  if (!title) return
  const patch = {}
  if (title !== workspaceTitle.value) patch.title = title
  if (languageDraft.value !== language.value) patch.locale = languageDraft.value
  userSaved.value = await saveSettings(patch)
  if (userSaved.value) titleDraft.value = workspaceTitle.value
}

async function addTab(title) {
  if (!canDiscard()) return

  const id = props.createId()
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
  const initial = definitions[type].initial
  const config = { ...initial, title: t(initial.title) }
  return replaceActiveBrix([...activeTab.value.brix, { id: props.createId(), type, config }])
}

function canLeave() {
  return pending.size ? window.confirm(t('workspace.discard')) : canDiscard()
}

function canDiscard() {
  const hasUnsavedSettings = settingsActive.value && userDirty.value
  return (!dirty.value && !hasUnsavedSettings) || window.confirm(t('workspace.discard'))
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
    if (!canLeave()) return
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
  <div class="workspace-design" :data-design="activeDesign" :style="themeStyles(designTheme)">
    <slot name="heading" :title="workspaceTitle" :heading-id="tabIdPrefix + '-heading'">
      <h1 :id="tabIdPrefix + '-heading'">{{ workspaceTitle }}</h1>
    </slot>
    <p v-if="error" role="alert">{{ t(error) }}</p>
    <p v-if="transferNotice" role="status">{{ t(transferNotice) }}</p>
    <fieldset v-if="workspace" class="workspace-surface" :aria-labelledby="tabIdPrefix + '-heading'" :style="{ ...themeStyles(workspaceTheme), backgroundImage: imageStyle(workspaceSettings.backgroundImage) }" :disabled="busy" @keydown.esc="restoreMaximized" @invalid.capture="localizeValidity" @input.capture="clearValidity">
      <nav :inert.attr="maximized !== null ? '' : null" :aria-label="t('workspace.nav')">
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
      <div v-if="toolbarTarget" :id="tabIdPrefix + '-tools'" class="workspace-tab-tools" :hidden="!editing || settingsActive" />
      <Teleport defer :to="toolbarTarget ?? 'body'" :disabled="!toolbarTarget">
        <header class="workspace-actions compact-icons" :inert.attr="maximized !== null || (toolbarTarget && busy) ? '' : null">
          <IconButton
            :icon="editing ? 'done' : 'edit'"
            :label="editing ? t('action.done') : t('workspace.edit')"
            @click="toggleMode"
          >
            <span v-if="toolbarTarget">{{ editing ? t('action.done') : t('action.edit') }}</span>
          </IconButton>
          <slot name="account-actions" />
          <Teleport defer :to="toolbarTarget ? '#' + tabIdPrefix + '-tools' : 'body'" :disabled="!toolbarTarget">
            <div v-if="editing && !settingsActive" class="tab-edit-controls compact-icons" :inert.attr="maximized !== null ? '' : null">
              <WorkspaceColumns :key="activeId" :columns="activeColumns" @save="updateColumns" />
              <div class="compact-icons brix-catalog">
                <IconButton icon="plus" :label="t('brix.add')" :aria-expanded="catalogOpen" @click="catalogOpen = !catalogOpen"><span v-if="toolbarTarget">{{ t('brix.add') }}</span></IconButton>
                <div v-show="catalogOpen" :aria-label="t('brix.catalog')">
                  <template v-for="(definition, type) in definitions" :key="type">
                    <div v-if="!sample || type !== 'api-table'" class="brix-catalog-item">
                      <IconButton icon="plus" :label="t(definition.add)" @click="add(type)">
                        <span v-if="toolbarTarget">{{ t(definition.title) }}</span>
                      </IconButton>
                      <span v-if="!toolbarTarget">{{ t(definition.title) }}</span>
                    </div>
                  </template>
                </div>
              </div>
            </div>
          </Teleport>
        </header>
      </Teleport>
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
            :class="{
              'brix-expanded': !isCollapsed(brix),
              'brix-tall': brix.height === 2,
              'brix-spanning': !isCollapsed(brix) && (brix.rowSpan ?? 1) > 1,
            }"
            :inert.attr="maximized !== null && maximized !== brix.id ? '' : null"
          >
            <BrixPanel :title="toolbarTarget || isCollapsed(brix) ? brix.config.title : undefined" :style="brixAppearance(brix.appearance)" :class="{ 'brix-maximized': maximized === brix.id, 'brix-collapsed': isCollapsed(brix) }">
              <template #actions>
                <IconButton
                  :icon="maximized === brix.id ? 'restore' : 'maximize'"
                  :label="maximized === brix.id ? t('brix.restore') : t('brix.maximize')"
                  @click="toggleMaximized(brix.id, $event)"
                />
                <IconButton
                  v-if="maximized !== brix.id"
                  :icon="isCollapsed(brix) ? 'expand' : 'collapse'"
                  :label="isCollapsed(brix) ? t('brix.expand') : t('brix.collapse')"
                  :aria-expanded="!isCollapsed(brix)"
                  @click="toggleCollapsed(brix)"
                />
                <template v-if="editing && !isCollapsed(brix)">
                  <IconButton
                    icon="edit"
                    class="brix-edit-button"
                    :label="t('brix.edit')"
                    :disabled="editor === brix.id"
                    :aria-expanded="editor === brix.id"
                    @click="openEditor(brix.id, $event)"
                  />
                  <IconButton icon="up" :label="t('brix.up')" :disabled="index === 0" @click="move(index, index - 1)" />
                  <IconButton icon="down" :label="t('brix.down')" :disabled="index === tab.brix.length - 1" @click="move(index, index + 1)" />
                  <IconButton icon="remove" :label="t('brix.remove')" @click="remove(index)" />
                </template>
              </template>
              <div v-show="!isCollapsed(brix)" class="brix-body">
                <component
                  :is="definitions[brix.type].component"
                  :config="brix.config"
                  v-bind="brix.type === 'embedded-application' ? { changePermission: (action, origin) => changeFramePermission(brix.id, action, origin) } : toolbarTarget && brix.type === 'link-collection' ? { showActionLabels: true } : {}"
                  :editing="editor === brix.id"
                  @change="edit(index, $event)"
                  @dirty="updateDirty(brix.id, $event)"
                >
                  <template v-if="editing" #settings>
                    <details>
                      <summary>{{ t('brix.settings') }}</summary>
                      <WorkspaceColumns
                        :columns="Math.min(brix.width ?? 1, activeColumns)"
                        :max="activeColumns"
                        :label="t('grid.width')"
                        name="width"
                        :form-label="t('grid.widthLabel')"
                        :save-label="t('grid.saveWidth')"
                        @save="updateLayout(index, 'width', $event)"
                      />
                      <WorkspaceColumns
                        :columns="brix.rowSpan ?? 1"
                        :label="t('grid.rows')"
                        name="rowSpan"
                        :form-label="t('grid.rowsLabel')"
                        :save-label="t('grid.saveRows')"
                        @save="updateLayout(index, 'rowSpan', $event)"
                      />
                      <label>
                        {{ t('grid.contentHeight') }}
                        <select :aria-label="t('grid.heightLabel')" :value="brix.height ?? 1" @change="updateLayout(index, 'height', Number($event.target.value))">
                          <option value="1">{{ t('grid.compact') }}</option>
                          <option value="2">{{ t('grid.tall') }}</option>
                        </select>
                      </label>
                      <label>
                        <input name="collapsedByDefault" type="checkbox" :checked="brix.collapsedByDefault" @change="saveStartupCollapse(index, $event.target.checked)">
                        {{ t('grid.startCollapsed') }}
                      </label>
                      <BrixColors
                        :appearance="brix.appearance ?? {}"
                        :theme="workspaceTheme"
                        @change="setBrixAppearance(index, $event)"
                      />
                      <WorkspaceImage
                        :label="t('brix.image')"
                        :image="brix.appearance?.image"
                        @change="setBrixAppearance(index, { image: $event })"
                      />
                    </details>
                    <label v-if="otherTabs.length">
                      {{ t('tabs.switch') }}
                      <select :aria-label="t('brix.moveTab')" @change="moveBrixToTab(index, $event)">
                        <option value="" disabled selected>{{ t('tabs.choose') }}</option>
                        <option v-for="other in otherTabs" :key="other.id" :value="other.id">{{ other.title }}</option>
                      </select>
                    </label>
                  </template>
                </component>
              </div>
            </BrixPanel>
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
        <div v-if="settingsActive" class="settings-grid">
          <SettingsCard icon="user" :title="t('settings.user')">
            <form :aria-label="t('settings.user')" @submit.prevent="saveUser">
              <label class="title-field">
                {{ t('workspace.title') }}
                <input class="form-control" v-model="titleDraft" name="workspace-title" required>
                <small v-if="!titleDraft.trim()" role="alert">{{ t('validation.required') }}</small>
              </label>
              <label class="title-field">
                {{ t('language.label') }}
                <select class="form-select" v-model="languageDraft" name="language">
                  <option v-for="(label, code) in languageOptions" :key="code" :value="code" :lang="code">{{ t(label) }}</option>
                </select>
              </label>
              <SettingsActions :dirty="userDirty" :saved="userSaved" :invalid="!titleDraft.trim()" @discard="resetUser" />
            </form>
          </SettingsCard>
          <SettingsCard icon="palette" :title="t('design.appearance')">
            <WorkspaceColors :settings="workspaceSettings" :design="activeDesign" :sample="sample" :save="saveSettings" @dirty="dirty = $event" />
            <slot name="appearance-settings" :settings="workspaceSettings" :design-theme="designTheme" :save-settings="saveSettings" :busy="busy" />
          </SettingsCard>
          <WorkspaceTransfer v-if="!sample" :title="workspaceTitle" :dirty="dirty || userDirty" :busy="busy" @import="importWorkspace" />
        </div>
      </section>
    </fieldset>
  </div>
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

:deep(.brix-actions) {
  display: flex;
  flex-wrap: nowrap;
  justify-content: flex-end;
  gap: var(--control-gap);
  align-items: center;
}

:deep(.brix-actions),
.brix-panel :deep(.brix-editor) {
  background: #fff;
  color: #000;
  color-scheme: light;
  padding: 0.375rem;
}

:deep(.brix-actions) {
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

.tab-edit-controls {
  display: contents;
}

.brix-catalog-item {
  display: flex;
  align-items: center;
  gap: var(--control-gap);
}

.brix-catalog-item + .brix-catalog-item {
  margin-block-start: 0.25rem;
}

@media (pointer: coarse) {
  .workspace-grid:has(.brix-actions .brix-edit-button) {
    --column-min: 19rem;
  }
}

:deep(.brix-collapsed-title) {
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
  gap: var(--control-gap);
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
/* A spanning Brix fills the rows without sizing them from its contents. */
.brix-spanning {
  contain: size;
}

.brix-spanning .brix-panel:not(.brix-maximized) {
  display: flex;
  flex-direction: column;
  block-size: 100%;
}

.brix-spanning .brix-panel:not(.brix-maximized) > :deep(.brix-actions) {
  flex-shrink: 0;
}

.brix-spanning .brix-panel:not(.brix-maximized) > .brix-body {
  overflow: auto;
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
