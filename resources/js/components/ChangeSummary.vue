<template>
  <div class="np-summary" role="region" :aria-label="__('Changes')">
    <div class="np-summary__lists">
      <ul v-if="grant.length > 0" class="np-list np-summary__grant">
        <li v-for="name in grant" :key="name">+ {{ labels[name] ?? name }}</li>
      </ul>
      <ul v-if="revoke.length > 0" class="np-list np-summary__revoke">
        <li v-for="name in revoke" :key="name">− {{ labels[name] ?? name }}</li>
      </ul>
      <p v-if="error" class="np-error">{{ error }}</p>
    </div>

    <div class="np-summary__actions">
      <button type="button" class="np-button" :disabled="busy" @click="$emit('cancel')">{{ __('Cancel') }}</button>
      <button type="button" class="np-button np-button--primary" :disabled="busy" @click="$emit('save')">{{ __('Save') }}</button>
    </div>
  </div>
</template>

<script>
/**
 * The permissions a save grants (+) and revokes (−), with the refusal of the last save.
 */
export default {
  props: {
    grant: { type: Array, required: true },
    revoke: { type: Array, required: true },
    labels: { type: Object, default: () => ({}) },
    error: { type: String, default: null },
    busy: { type: Boolean, default: false },
  },

  emits: ['cancel', 'save'],
}
</script>
