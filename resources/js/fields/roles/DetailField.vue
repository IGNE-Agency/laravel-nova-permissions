<template>
  <PanelItem :index="index" :field="field">
    <template #value>
      <RoleBadges :roles="field.value || []" />
    </template>
  </PanelItem>
</template>

<script>
import RoleBadges from './RoleBadges.vue'

/**
 * The roles field on a resource's detail page.
 */
export default {
  components: { RoleBadges },

  props: ['index', 'resource', 'resourceName', 'resourceId', 'field'],
}
</script>
