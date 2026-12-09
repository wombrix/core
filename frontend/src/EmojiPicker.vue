<script>
import { computed, nextTick, onMounted, ref, shallowRef, watch } from 'vue'
import data from 'emojibase-data/de/compact.json'
import messages from 'emojibase-data/de/messages.json'

const columns = 6
const pageSize = 72
const normalize = (value) => value.toLocaleLowerCase('de').normalize('NFD').replace(/\p{M}/gu, '')
const symbol = (emoji) => emoji.unicode.replace(/(\p{Emoji_Presentation})\uFE0F/gu, '$1')
const categories = messages.groups
const catalog = data.filter((emoji) => Number.isInteger(emoji.group)).map((emoji) => ({
  ...emoji,
  keywords: normalize([emoji.label, emoji.tags, emoji.unicode].flat().join(' ')),
  keyLabel: normalize(emoji.label),
}))

export default {
  props: { value: { type: String, required: true } },
  emits: ['select', 'close'],
  setup(_, { emit }) {
    const query = ref('')
    const category = ref('')
    const limit = ref(pageSize)
    const active = ref(0)
    const variant = shallowRef(null)
    const search = ref(null)
    const grid = ref(null)
    const tones = ref(null)
    const matches = computed(() => {
      const term = normalize(query.value.trim())
      return catalog.filter((emoji) => (category.value === '' || emoji.group === category.value) && emoji.keywords.includes(term))
        .sort((a, b) => Number(b.keyLabel === term) - Number(a.keyLabel === term))
    })
    const displayed = computed(() => matches.value.slice(0, limit.value))
    const offsets = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: columns, ArrowUp: -columns }

    onMounted(() => search.value.focus())
    watch([query, category], () => {
      active.value = 0
      limit.value = pageSize
      variant.value = null
    })

    function focusEmoji(index) {
      active.value = index
      grid.value.children[index].focus()
    }

    function navigate(event, index) {
      let next
      if (event.key === 'Home') next = 0
      else if (event.key === 'End') next = displayed.value.length - 1
      else if (Object.hasOwn(offsets, event.key)) next = index + offsets[event.key]
      else return
      event.preventDefault()
      focusEmoji(Math.max(0, Math.min(displayed.value.length - 1, next)))
    }

    async function showMore() {
      const next = limit.value
      limit.value += pageSize
      await nextTick()
      focusEmoji(next)
    }

    async function choose(emoji, index) {
      if (!emoji.skins) {
        emit('select', symbol(emoji))
        return
      }
      active.value = index
      variant.value = emoji
      await nextTick()
      tones.value.querySelector('button').focus()
    }

    function returnToEmoji() {
      variant.value = null
      focusEmoji(active.value)
    }

    return {
      query, category, limit, active, variant, search, grid, tones, matches, displayed, categories,
      symbol, navigate, showMore, choose, returnToEmoji, columns,
    }
  },
}
</script>

<template>
  <div class="emoji-picker" role="group" aria-label="Emoji-Auswahl" @keydown.esc.stop="$emit('close')">
    <label>Emoji suchen <input ref="search" v-model="query" name="emoji-search" type="search" @keydown.enter.prevent></label>
    <label>
      Kategorie
      <select v-model="category" name="emoji-category">
        <option value="">Alle Kategorien</option>
        <option v-for="group in categories" :key="group.key" :value="group.order">{{ group.message }}</option>
      </select>
    </label>

    <p v-if="!displayed.length" role="status">Keine Emojis gefunden.</p>
    <div ref="grid" class="emoji-grid" :style="{ '--emoji-columns': columns }" role="group" aria-label="Emojis">
      <button
        v-for="(emoji, index) in displayed"
        :key="emoji.hexcode"
        type="button"
        data-emoji
        :tabindex="index === active ? 0 : -1"
        :aria-label="emoji.skins ? emoji.label + ', Hauttöne verfügbar' : emoji.label"
        :aria-pressed="symbol(emoji) === value"
        :title="emoji.label"
        @focus="active = index"
        @keydown="navigate($event, index)"
        @click="choose(emoji, index)"
      >{{ symbol(emoji) }}</button>
    </div>

    <div v-if="variant" ref="tones" class="emoji-variants" role="group" :aria-label="'Hauttöne für ' + variant.label">
      <button
        v-for="emoji in [variant, ...variant.skins]"
        :key="emoji.hexcode"
        type="button"
        data-emoji-tone
        :aria-label="emoji.label"
        :aria-pressed="symbol(emoji) === value"
        :title="emoji.label"
        @click="$emit('select', symbol(emoji))"
      >{{ symbol(emoji) }}</button>
      <button type="button" @click="returnToEmoji">Zurück zu Emojis</button>
    </div>

    <button v-if="matches.length > limit" type="button" @click="showMore">Weitere Emojis anzeigen</button>
    <button type="button" @click="$emit('close')">Auswahl schließen</button>
  </div>
</template>

<style scoped>
.emoji-picker {
  inline-size: min(100%, 22rem);
  display: grid;
  gap: 0.35rem;
  padding: 0.4rem;
  border: 1px solid currentColor;
  border-radius: 0.3rem;
  box-sizing: border-box;
}

label {
  display: grid;
  gap: 0.15rem;
}

input,
select {
  inline-size: 100%;
  min-inline-size: 0;
  box-sizing: border-box;
}

.emoji-grid {
  display: grid;
  grid-template-columns: repeat(var(--emoji-columns), minmax(0, 1fr));
  gap: 0.2rem;
  max-block-size: 12rem;
  overflow-y: auto;
  padding: 0.15rem;
}

.emoji-variants {
  display: flex;
  gap: 0.2rem;
  flex-wrap: wrap;
  border-block-start: 1px solid currentColor;
  padding-block-start: 0.3rem;
}

[data-emoji],
[data-emoji-tone] {
  font-size: 1.15rem;
  padding: 0;
  min-block-size: 1.9rem;
}

[data-emoji-tone] {
  min-inline-size: 1.9rem;
}

button[aria-pressed="true"] {
  outline: 2px solid currentColor;
  outline-offset: -2px;
}

button:focus-visible {
  outline: 2px solid #1859a5;
  outline-offset: -2px;
}

@media (pointer: coarse) {
  [data-emoji],
  [data-emoji-tone] {
    min-block-size: 2.45rem;
  }
}
</style>
