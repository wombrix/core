<script>
import { t } from './i18n.js'
import { computed, defineAsyncComponent, h, ref, shallowRef, useId, watch } from 'vue'
import IconButton from './IconButton.vue'
import { useBrixDraft } from './useBrixDraft.js'

const icons = new Map([
  ['icon:link', { label: 'symbol.link', path: 'M10 13a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-2 2m3 5a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l2-2' }],
  ['icon:folder', { label: 'symbol.folder', path: 'M3 5h6l2 2h10v12H3z' }],
  ['icon:star', { label: 'symbol.star', path: 'm12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-2.9-5.6 2.9 1.1-6.2L3 9.6l6.2-.9z' }],
  ['icon:book', { label: 'symbol.book', path: 'M12 5c-2-2-6-2-9-1v15c3-1 7-1 9 1 2-2 6-2 9-1V4c-3-1-7-1-9 1v15' }],
  ['icon:calendar', { label: 'symbol.calendar', path: 'M3 5h18v16H3zM3 10h18M8 3v4m8-4v4' }],
  ['icon:mail', { label: 'symbol.mail', path: 'M3 5h18v14H3zM3 6l9 7 9-7' }],
  ['icon:home', { label: 'symbol.home', path: 'm3 11 9-8 9 8M5 10v11h14V10m-9 11v-7h4v7' }],
  ['icon:globe', { label: 'symbol.globe', path: 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM3 12h18M12 3a14 14 0 0 0 0 18 14 14 0 0 0 0-18Z' }],
])
const EmojiPicker = defineAsyncComponent({
  loader: () => import('./EmojiPicker.vue'),
  errorComponent: { render: () => h('p', { role: 'alert' }, t('emoji.loadFailed')) },
})

export default {
  methods: { t },
  components: { IconButton, EmojiPicker },
  props: {
    config: { type: Object, required: true },
    editing: Boolean,
    showActionLabels: Boolean,
  },
  emits: ['change', 'dirty'],
  setup(props, { emit }) {
    const { draft, error } = useBrixDraft(props, emit)
    const openSymbol = ref(null)
    const symbolTrigger = shallowRef(null)
    const symbolGroup = useId()
    watch(() => props.editing, () => { openSymbol.value = null })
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
        error.value = 'links.invalidUrl'
        return
      }

      error.value = ''
      emit('change', { title: draft.value.title, links: draft.value.links.map((link) => ({ ...link, url: new URL(link.url).href })) })
    }

    function toggleSymbols(index, event) {
      symbolTrigger.value = event.currentTarget
      openSymbol.value = openSymbol.value === index ? null : index
    }

    function closeSymbols() {
      openSymbol.value = null
      symbolTrigger.value.focus()
    }

    function selectSymbol(link, symbol) {
      link.icon = symbol
      closeSymbols()
    }

    function removeLink(index) {
      openSymbol.value = null
      draft.value.links.splice(index, 1)
    }

    return {
      draft, error, visibleLinks, icons, openSymbol, symbolGroup,
      addLink, save, toggleSymbols, closeSymbols, selectSymbol, removeLink,
    }
  },
}
</script>

<template>
  <section>
    <div v-if="editing || $slots.settings" class="brix-editor compact-icons">
      <form v-if="editing" @submit.prevent="save">
        <label class="title-field">{{ t('links.title') }} <input v-model="draft.title" name="collection-title" required></label>
        <fieldset v-for="(link, index) in draft.links" :key="index">
          <legend>{{ t('links.number', { number: index + 1 }) }}</legend>
          <label class="link-field">{{ t('field.title') }} <input v-model="link.title" name="link-title" required></label>
          <label class="link-field">{{ t('field.address') }} <input v-model="link.url" name="link-url" type="url" required></label>
          <div class="link-symbol-field">
            <div class="link-symbol-controls">
              <button
                type="button"
                data-symbol-open
                :aria-expanded="openSymbol === index"
                :aria-controls="symbolGroup + '-' + index"
                @click="toggleSymbols(index, $event)"
              >
                <span v-if="icons.has(link.icon)">{{ t('links.legacySymbol', { name: t(icons.get(link.icon).label) }) }}</span>
                <span v-else-if="link.icon">{{ t('links.changeSymbol', { symbol: link.icon }) }}</span>
                <span v-else>{{ t('links.pickSymbol') }}</span>
              </button>
              <button type="button" data-symbol-clear @click="link.icon = ''; openSymbol = null">{{ t('links.clearSymbol') }}</button>
            </div>
            <IconButton icon="remove" :label="t('links.remove')" data-remove-link @click="removeLink(index)" />
          </div>
          <div :id="symbolGroup + '-' + index">
            <EmojiPicker
              v-if="openSymbol === index"
              :value="link.icon"
              @select="selectSymbol(link, $event)"
              @close="closeSymbols"
            />
          </div>
        </fieldset>
        <p v-if="error" role="alert">{{ t(error) }}</p>
        <div class="control-row">
          <IconButton icon="plus" :label="t('links.add')" data-add-link @click="addLink"><span v-if="showActionLabels">{{ t('links.add') }}</span></IconButton>
          <IconButton icon="done" :label="t('links.save')" type="submit"><span v-if="showActionLabels">{{ t('links.save') }}</span></IconButton>
        </div>
      </form>
      <slot name="settings" />
    </div>

    <div class="brix-content">
      <h2>{{ config.title }}</h2>
      <ul>
        <li v-for="(link, index) in visibleLinks" :key="index">
          <a :href="link.url" target="_blank" rel="noopener noreferrer"><svg v-if="icons.has(link.icon)" class="link-symbol" aria-hidden="true" focusable="false" viewBox="0 0 24 24">
              <path :d="icons.get(link.icon).path" />
            </svg>
            <span v-else-if="link.icon" aria-hidden="true">{{ link.icon + ' ' }}</span>{{ link.title }}</a>
        </li>
      </ul>
    </div>
  </section>
</template>

<style scoped>
.brix-editor fieldset {
  min-inline-size: 0;
  margin-inline: 0;
}

.link-field {
  display: grid;
  gap: 0.125rem;
  margin-block-end: 0.375rem;
}

.link-field input {
  box-sizing: border-box;
  inline-size: 100%;
  min-inline-size: 0;
}

.link-symbol-field {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: var(--control-gap);
}

.link-symbol-controls {
  display: flex;
  gap: var(--control-gap);
  flex-wrap: wrap;
}

.link-symbol {
  width: 1em;
  height: 1em;
  margin-inline-end: 0.25em;
  vertical-align: -0.125em;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 2;
}
</style>
