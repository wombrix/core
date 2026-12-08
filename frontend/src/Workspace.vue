<script setup>
import { onMounted, ref } from 'vue'
import LinkCollection from './LinkCollection.vue'

const workspace = ref(null)
const busy = ref(true)
const error = ref('')
const definitions = [{ id: 'link-collection', title: 'Link-Sammlung' }]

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
  return save([...workspace.value.brix, { id: crypto.randomUUID(), type, config: { title: 'Meine Links', links: [] } }])
}

function edit(index, config) {
  const brix = [...workspace.value.brix]
  brix[index] = { ...brix[index], config }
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
      <button v-for="definition in definitions" :key="definition.id" type="button" @click="add(definition.id)">
        {{ definition.title }} hinzufügen
      </button>
    </div>
    <article v-for="(brix, index) in workspace.brix" :key="brix.id">
      <LinkCollection :config="brix.config" @change="edit(index, $event)" />
      <button type="button" :disabled="index === 0" @click="move(index, index - 1)">Nach oben</button>
      <button type="button" :disabled="index === workspace.brix.length - 1" @click="move(index, index + 1)">Nach unten</button>
      <button type="button" @click="remove(index)">Brix entfernen</button>
    </article>
  </fieldset>
</template>
