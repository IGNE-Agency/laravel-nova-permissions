<template>
  <DialogFrame :title="__('Unsaved changes')" @close="$emit('stay')">
    <p>{{ __('You have changes to this role that are not saved yet. Discard them?') }}</p>

    <template #footer>
      <button type="button" class="np-button" @click="$emit('stay')">{{ __('Keep editing') }}</button>
      <button type="button" class="np-button np-button--danger" @click="$emit('discard')">{{ __('Discard changes') }}</button>
    </template>
  </DialogFrame>
</template>

<script>
import DialogFrame from './DialogFrame.vue'

/**
 * Asks before unsaved changes to a role are lost.
 */
export default {
  components: { DialogFrame },

  emits: ['stay', 'discard'],
}
</script>
