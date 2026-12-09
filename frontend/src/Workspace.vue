<script setup>
import { nextTick, onMounted, ref } from 'vue'
import ApiTable from './ApiTable.vue'
import EmbeddedApplication from './EmbeddedApplication.vue'
import IconButton from './IconButton.vue'
import LinkCollection from './LinkCollection.vue'
import MarkdownBrix from './MarkdownBrix.vue'

const workspace = ref(null)
const busy = ref(true)
const error = ref('')
const editing = ref(false)
const editor = ref(null)
const dirty = ref(false)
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
  } catch {
    error.value = 'Der Workspace konnte nicht geladen werden.'
  } finally {
    busy.value = false
  }
})

async function save(brix) {
  busy.value = true
  error.value = ''
  try {
    const token = document.querySelector('form[action="/logout"] input[name="csrf"]').value
    const response = await fetch('/api/workspace', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
      body: JSON.stringify({ revision: workspace.value.revision, brix }),
    })
    if (response.status === 409) {
      error.value = 'Der Workspace wurde in einem anderen Fenster geändert. Lade die Seite neu.'
    } else if (response.status === 422) {
      error.value = 'Die Eingaben konnten nicht gespeichert werden. Prüfe die Angaben.'
    } else if (response.ok) {
      workspace.value = await response.json()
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

function add(type) {
  return save([...workspace.value.brix, { id: crypto.randomUUID(), type, config: definitions[type].initial }])
}

function canDiscard() {
  return !dirty.value || window.confirm('Ungespeicherte Eingaben verwerfen?')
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
  }
  editing.value = !editing.value
}

function updateDirty(id, value) {
  if (editor.value === id) dirty.value = value
}

async function edit(index, config) {
  const brix = [...workspace.value.brix]
  brix[index] = { ...brix[index], config }
  if (await save(brix)) {
    const button = editorButton
    setEditor(null)
    await nextTick()
    button.focus()
  }
}

function resize(index, dimension, value) {
  const brix = [...workspace.value.brix]
  brix[index] = { ...brix[index], [dimension]: Number(value) }
  return save(brix)
}

function move(from, to) {
  const brix = [...workspace.value.brix]
  const [item] = brix.splice(from, 1)
  brix.splice(to, 0, item)
  return save(brix)
}

async function remove(index) {
  const brix = [...workspace.value.brix]
  const [removed] = brix.splice(index, 1)
  const removesEditor = editor.value === removed.id
  if (removesEditor && !canDiscard()) return
  if (await save(brix) && removesEditor) setEditor(null)
}
</script>

<template>
  <p v-if="error" role="alert">{{ error }}</p>
  <fieldset v-if="workspace" :disabled="busy">
    <legend>Workspace</legend>
    <header>
      <IconButton
        :icon="editing ? 'done' : 'edit'"
        :label="editing ? 'Fertig' : 'Workspace bearbeiten'"
        @click="toggleMode"
      />
      <details v-if="editing">
        <summary>Brix hinzufügen</summary>
        <div aria-label="Brix-Katalog">
          <button v-for="(definition, type) in definitions" :key="type" type="button" @click="add(type)">
            {{ definition.title }} hinzufügen
          </button>
        </div>
      </details>
    </header>
    <div class="workspace-grid">
      <article
        v-for="(brix, index) in workspace.brix"
        :key="brix.id"
        :style="{ gridColumn: 'span ' + (brix.width ?? 1), gridRow: 'span ' + (brix.height ?? 1) }"
      >
        <div v-if="editing" class="brix-actions" aria-label="Brix-Aktionen" role="group">
          <IconButton
            icon="edit"
            label="Bearbeiten"
            :disabled="editor === brix.id"
            :aria-expanded="editor === brix.id"
            @click="openEditor(brix.id, $event)"
          />
          <IconButton icon="up" label="Nach oben" :disabled="index === 0" @click="move(index, index - 1)" />
          <IconButton icon="down" label="Nach unten" :disabled="index === workspace.brix.length - 1" @click="move(index, index + 1)" />
          <IconButton icon="remove" label="Brix entfernen" @click="remove(index)" />
        </div>
        <component
          :is="definitions[brix.type].component"
          :config="brix.config"
          :editing="editor === brix.id"
          @change="edit(index, $event)"
          @dirty="updateDirty(brix.id, $event)"
        />
        <div v-if="editing">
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
        </div>
      </article>
    </div>
  </fieldset>
</template>

<style scoped>
.brix-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 0.375rem;
}

header {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
}

.workspace-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  grid-auto-rows: minmax(9rem, auto);
  gap: 1rem;
  margin-top: 1rem;
}

article {
  border: 1px solid #8a94a5;
  border-radius: 0.5rem;
  padding: 0.75rem;
  min-width: 0;
  overflow-wrap: anywhere;
}
</style>
