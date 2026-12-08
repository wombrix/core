<script>
import { computed } from 'vue'
import { useBrixDraft } from './useBrixDraft.js'

export default {
  props: {
    config: { type: Object, required: true },
    editing: Boolean,
  },
  emits: ['change', 'dirty'],
  setup(props, { emit }) {
    const { draft, error } = useBrixDraft(props, emit)
    const visibleLinks = computed(() => props.config.links.filter((link) => isWebUrl(link.url)))

    function isWebUrl(value) {
      try {
        return ['http:', 'https:'].includes(new URL(value).protocol)
      } catch {
        return false
      }
    }

    function addLink() {
      draft.value.links.push({ title: '', url: '', icon: '' })
    }

    function save() {
      if (draft.value.links.some((link) => !isWebUrl(link.url))) {
        error.value = 'Gib für jeden Link eine gültige HTTP- oder HTTPS-Adresse ein.'
        return
      }

      error.value = ''
      emit('change', { title: draft.value.title, links: draft.value.links.map((link) => ({ ...link, url: new URL(link.url).href })) })
    }

    return { draft, error, visibleLinks, addLink, save }
  },
}
</script>

<template>
  <section>
    <h2>{{ config.title }}</h2>
    <ul>
      <li v-for="(link, index) in visibleLinks" :key="index">
        <a :href="link.url" target="_blank" rel="noopener noreferrer">
          {{ link.icon }} {{ link.title }}
        </a>
      </li>
    </ul>

    <form v-if="editing" @submit.prevent="save">
      <label>Titel der Sammlung <input v-model="draft.title" name="collection-title" required></label>
      <fieldset v-for="(link, index) in draft.links" :key="index">
        <legend>Link {{ index + 1 }}</legend>
        <label>Titel <input v-model="link.title" name="link-title" required></label>
        <label>Adresse <input v-model="link.url" name="link-url" type="url" required></label>
        <label>
          Symbol
          <select v-model="link.icon">
            <option value="">Kein Symbol</option>
            <option value="🔗">Link</option>
            <option value="📁">Ordner</option>
            <option value="⭐">Stern</option>
          </select>
        </label>
        <button type="button" data-remove-link @click="draft.links.splice(index, 1)">Link entfernen</button>
      </fieldset>
      <p v-if="error" role="alert">{{ error }}</p>
      <button type="button" data-add-link @click="addLink">Link hinzufügen</button>
      <button type="submit">Sammlung speichern</button>
    </form>
  </section>
</template>
