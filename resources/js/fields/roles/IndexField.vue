<template>
  <RoleBadges :roles="field.value || []" />
</template>

<script>
import RoleBadges from './RoleBadges.vue'

/**
 * The roles field on a resource index.
 */
export default {
  components: { RoleBadges },

  props: ['resourceName', 'field'],
}
</script>
