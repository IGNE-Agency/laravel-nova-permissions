<template>
  <teleport to="body">
    <div class="np-dialog-backdrop" @click.self="$emit('close')" @keydown.esc="$emit('close')">
      <div class="np-dialog" role="dialog" aria-modal="true" :aria-label="title">
        <h2 class="np-dialog__title">{{ title }}</h2>
        <div class="np-dialog__body">
          <slot />
        </div>
        <div class="np-dialog__footer">
          <slot name="footer" />
        </div>
      </div>
    </div>
  </teleport>
</template>

<script>
/**
 * The frame of the tool's dialogs: a title, a body and the buttons.
 */
export default {
  props: {
    title: { type: String, required: true },
  },

  emits: ['close'],
}
</script>
