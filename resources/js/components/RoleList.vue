<template>
  <div class="np-role-list">
    <div class="np-role-list__toolbar">
      <input
        v-model="search"
        type="search"
        class="np-input"
        :placeholder="__('Search roles')"
        :aria-label="__('Search roles')"
      />
      <button
        type="button"
        class="np-button np-button--primary"
        :disabled="!mayCreate"
        :title="mayCreate ? '' : createDenialReason"
        @click="$emit('create')"
      >
        {{ __('New role') }}
      </button>
    </div>

    <p v-if="filteredRoles.length === 0" class="np-muted np-pad">{{ __('No roles found.') }}</p>

    <ul class="np-role-list__items">
      <li v-for="role in filteredRoles" :key="role.key">
        <button
          type="button"
          class="np-role-list__item"
          :class="{ 'np-role-list__item--active': role.key === selectedKey }"
          @click="$emit('select', role.key)"
        >
          <span class="np-role-list__name">
            <span v-if="!role.mayEdit" :title="role.editDenialReason" :aria-label="__('Locked')">🔒</span>
            {{ role.name }}
          </span>
          <PermissionDots :summary="role.summary" />
        </button>
      </li>
    </ul>
  </div>
</template>

<script>
import PermissionDots from './PermissionDots.vue'

/**
 * Every role, searchable, with its dots per space and a lock for roles the user may not edit.
 */
export default {
  components: { PermissionDots },

  props: {
    roles: { type: Array, required: true },
    selectedKey: { type: String, default: null },
    mayCreate: { type: Boolean, default: false },
    createDenialReason: { type: String, default: null },
  },

  emits: ['select', 'create'],

  data: () => ({ search: '' }),

  computed: {
    filteredRoles() {
      const search = this.search.trim().toLowerCase()

      return search === '' ? this.roles : this.roles.filter(role => role.name.toLowerCase().includes(search))
    },
  },
}
</script>
