<script setup>
import { onMounted, ref } from 'vue'
import ApiTable from './ApiTable.vue'
import EmbeddedApplication from './EmbeddedApplication.vue'
import LinkCollection from './LinkCollection.vue'
import MarkdownBrix from './MarkdownBrix.vue'

const workspace = ref(null)
const busy = ref(true)
const error = ref('')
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
      return
    }
    if (!response.ok) throw new Error('Workspace could not be saved')
    workspace.value = await response.json()
  } catch {
    error.value = 'Der Workspace konnte nicht gespeichert werden.'
  } finally {
    busy.value = false
  }
}

function add(type) {
  return save([...workspace.value.brix, { id: crypto.randomUUID(), type, config: definitions[type].initial }])
}

function edit(index, config) {
  const brix = [...workspace.value.brix]
  brix[index] = { ...brix[index], config }
  return save(brix)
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

function remove(index) {
  const brix = [...workspace.value.brix]
  brix.splice(index, 1)
  return save(brix)
}
</script>

<template>
  <p v-if="error" role="alert">{{ error }}</p>
  <fieldset v-if="workspace" :disabled="busy">
    <legend>Workspace</legend>
    <div aria-label="Brix-Katalog">
      <button v-for="(definition, type) in definitions" :key="type" type="button" @click="add(type)">
        {{ definition.title }} hinzufügen
      </button>
    </div>
    <div class="workspace-grid">
      <article
        v-for="(brix, index) in workspace.brix"
        :key="brix.id"
        :style="{ gridColumn: 'span ' + (brix.width ?? 1), gridRow: 'span ' + (brix.height ?? 1) }"
      >
        <component :is="definitions[brix.type].component" :config="brix.config" @change="edit(index, $event)" />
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
        <button type="button" :disabled="index === workspace.brix.length - 1" @click="move(index, index + 1)">Nach unten</button>
        <button type="button" @click="remove(index)">Brix entfernen</button>
      </article>
    </div>
  </fieldset>
</template>

<style scoped>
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
