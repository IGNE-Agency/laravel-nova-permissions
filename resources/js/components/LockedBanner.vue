<template>
  <div class="np-banner" role="status">
    <span aria-hidden="true">🔒</span>
    <span>
      <strong>{{ __('Read only.') }}</strong>
      {{ reason }}
    </span>
  </div>
</template>

<script>
/**
 * Tells the user why they may look at a role but not change it.
 */
export default {
  props: {
    reason: { type: String, required: true },
  },
}
</script>
