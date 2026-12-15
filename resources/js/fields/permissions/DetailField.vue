<template>
  <PanelItem :index="index" :field="field">
    <template #value>
      <div class="np-field">
        <PermissionDots :summary="field.summary || []" />
        <button
          v-if="lines.length > 0"
          type="button"
          class="np-permission-toggle"
          :aria-expanded="showsDetails ? 'true' : 'false'"
          @click="showsDetails = !showsDetails"
        >{{ showsDetails ? __('Hide details') : __('Show details') }}</button>

        <div v-if="showsDetails" class="np-permission-details">
          <input
            v-if="lines.length > searchThreshold"
            v-model="search"
            type="search"
            class="np-input"
            :placeholder="__('Search permissions')"
          />
          <ul class="np-list">
            <li v-for="line in visibleLines" :key="line.name" class="np-permission-line">
              <span>{{ line.place }}: {{ line.label }}</span>
              <span class="np-muted">{{ line.source }}</span>
            </li>
          </ul>
          <p v-if="visibleLines.length === 0" class="np-muted">{{ __('No permissions found.') }}</p>
        </div>
      </div>
    </template>
  </PanelItem>
</template>

<script>
import PermissionDots from '../../components/PermissionDots.vue'

/**
 * The permissions field on a user's detail page: a dot per space, and on request a compact list
 * of every permission with where it comes from. Long lists get a search box.
 */
export default {
  components: { PermissionDots },

  props: ['index', 'resource', 'resourceName', 'resourceId', 'field'],

  data: () => ({
    showsDetails: false,
    search: '',
    searchThreshold: 20,
  }),

  computed: {
    lines() {
      return (this.field.granted || []).flatMap(space =>
        space.subjects.flatMap(subject =>
          subject.permissions.map(permission => ({
            name: permission.name,
            label: permission.label,
            place: `${space.label} › ${subject.label}`,
            source: this.sourceOf(permission),
          }))
        )
      )
    },

    visibleLines() {
      const search = this.search.trim().toLowerCase()

      if (search === '') {
        return this.lines
      }

      return this.lines.filter(line =>
        [line.name, line.label, line.place, line.source].some(text => text.toLowerCase().includes(search))
      )
    },
  },

  methods: {
    sourceOf(permission) {
      const sources = []

      if (permission.roles.length > 0) {
        sources.push(this.__('via :roles', { roles: permission.roles.join(', ') }))
      }

      if (permission.direct) {
        sources.push(this.__('direct'))
      }

      if (permission.implied) {
        sources.push(this.__('(implied)'))
      }

      return sources.join(', ')
    },
  },
}
</script>
