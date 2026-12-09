<script>
import IconButton from './IconButton.vue'
import { computed } from 'vue'

const fields = {
  background: { title: 'Kachelhintergrund', inherited: 'tileBackground' },
  text: { title: 'Kacheltext', inherited: 'tileText' },
}

export default {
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
    <legend>Kachelfarben</legend>
    <div v-for="(field, name) in fields" :key="name">
      <label>
        {{ field.title }}
        <input :value="values[name]" type="color" @change="$emit('change', { [name]: $event.target.value })">
      </label>
      <IconButton
        icon="restore"
        :label="field.title + ' erben'"
        :disabled="!appearance[name]"
        @click="$emit('change', { [name]: null })"
      />
    </div>
  </fieldset>
</template>
