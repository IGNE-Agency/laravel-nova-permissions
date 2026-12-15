<template>
  <span class="np-field">
    <template v-if="roles.length > 0">
      <span v-for="role in roles" :key="role.key" class="np-badge">{{ role.name }}</span>
    </template>
    <span v-else>&mdash;</span>
  </span>
</template>

<script>
/**
 * The roles a user holds, as badges.
 */
export default {
  props: {
    roles: { type: Array, required: true },
  },
}
</script>
