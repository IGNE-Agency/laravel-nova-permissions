<template>
  <DialogFrame :title="__('Copy :role', { role: role.name })" @close="$emit('close')">
    <form :id="formId" @submit.prevent="$emit('submit', name.trim())">
      <label class="np-label" :for="`${formId}-name`">{{ __('Name of the copy') }}</label>
      <input :id="`${formId}-name`" v-model="name" type="text" class="np-input" maxlength="255" required />
      <p v-if="error" class="np-error">{{ error }}</p>
    </form>

    <p v-if="loading" class="np-muted">{{ __('Loading…') }}</p>
    <div v-else-if="ungrantable.length > 0" class="np-warning">
      <p>{{ __('You may not grant these permissions, so the copy will not have them:') }}</p>
      <ul class="np-list">
        <li v-for="name in ungrantable" :key="name">{{ labels[name] ?? name }}</li>
      </ul>
    </div>

    <template #footer>
      <button type="button" class="np-button" @click="$emit('close')">{{ __('Cancel') }}</button>
      <button type="submit" class="np-button np-button--primary" :form="formId" :disabled="loading || busy || name.trim() === ''">
        {{ ungrantable.length > 0 ? __('Copy without these') : __('Copy') }}
      </button>
    </template>
  </DialogFrame>
</template>

<script>
import DialogFrame from './DialogFrame.vue'

/**
 * Copies a role under a new name, after showing which of its permissions the copy will not get.
 */
export default {
  components: { DialogFrame },

  props: {
    role: { type: Object, required: true },
    ungrantable: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
    loading: { type: Boolean, default: false },
    error: { type: String, default: null },
    busy: { type: Boolean, default: false },
  },

  emits: ['submit', 'close'],

  data() {
    return {
      name: this.__(':role (copy)', { role: this.role.name }),
      formId: `np-copy-${Math.random().toString(36).slice(2)}`,
    }
  },
}
</script>
