<template>
  <span class="np-field">
    <PermissionDots :summary="field.summary || []" />
  </span>
</template>

<script>
import PermissionDots from '../../components/PermissionDots.vue'

/**
 * The permissions field on a resource index: a dot per space.
 */
export default {
  components: { PermissionDots },

  props: ['resourceName', 'field'],
}
</script>
