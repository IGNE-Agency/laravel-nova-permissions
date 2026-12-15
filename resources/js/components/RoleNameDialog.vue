<template>
  <DialogFrame :title="title" @close="$emit('close')">
    <form :id="formId" @submit.prevent="$emit('submit', name.trim())">
      <label class="np-label" :for="`${formId}-name`">{{ __('Name') }}</label>
      <input :id="`${formId}-name`" ref="name" v-model="name" type="text" class="np-input" maxlength="255" required />
      <p v-if="error" class="np-error">{{ error }}</p>
    </form>

    <template #footer>
      <button type="button" class="np-button" @click="$emit('close')">{{ __('Cancel') }}</button>
      <button type="submit" class="np-button np-button--primary" :form="formId" :disabled="busy || name.trim() === ''">
        {{ submitLabel }}
      </button>
    </template>
  </DialogFrame>
</template>

<script>
import DialogFrame from './DialogFrame.vue'

/**
 * Asks for a role's name: for a new role, or a new name for one.
 */
export default {
  components: { DialogFrame },

  props: {
    title: { type: String, required: true },
    submitLabel: { type: String, required: true },
    initialName: { type: String, default: '' },
    error: { type: String, default: null },
    busy: { type: Boolean, default: false },
  },

  emits: ['submit', 'close'],

  data() {
    return { name: this.initialName, formId: `np-role-name-${Math.random().toString(36).slice(2)}` }
  },

  mounted() {
    this.$refs.name.focus()
  },
}
</script>
