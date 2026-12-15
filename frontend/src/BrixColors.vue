<script>
import { t } from './i18n.js'
import IconButton from './IconButton.vue'
import { computed } from 'vue'

const fields = {
  background: { title: 'brix.background', inherited: 'tileBackground' },
  text: { title: 'brix.text', inherited: 'tileText' },
}

export default {
  methods: { t },
  components: { IconButton },
  props: {
    appearance: { type: Object, required: true },
    theme: { type: Object, required: true },
  },
  emits: ['change'],
  setup(props) {
    const values = computed(() => Object.fromEntries(Object.entries(fields).map(([name, field]) => [
      name, props.appearance[name] ?? props.theme[field.inherited],
    ])))
    return { fields, values }
  },
}
</script>

<template>
  <fieldset>
    <legend>{{ t('brix.colors') }}</legend>
    <div class="control-row" v-for="(field, name) in fields" :key="name">
      <label class="color-field">
        {{ t(field.title) }}
        <code>{{ values[name] }}</code>
        <input :value="values[name]" type="color" @change="$emit('change', { [name]: $event.target.value })">
      </label>
      <IconButton
        icon="restore"
        :label="t('appearance.inherit', { field: t(field.title) })"
        :disabled="!appearance[name]"
        @click="$emit('change', { [name]: null })"
      />
    </div>
  </fieldset>
</template>
