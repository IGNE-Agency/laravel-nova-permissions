<template>
  <div class="np-matrix">
    <input
      v-model="search"
      type="search"
      class="np-input np-matrix__search"
      :placeholder="__('Search permissions')"
      :aria-label="__('Search permissions')"
    />

    <section v-for="space in visibleTree" :key="space.key" class="np-matrix__space">
      <header class="np-matrix__space-header">
        <button type="button" class="np-matrix__toggle" :aria-expanded="isOpen(space.key)" @click="toggleOpen(space.key)">
          <span aria-hidden="true">{{ isOpen(space.key) ? '▾' : '▸' }}</span>
          {{ space.label }}
        </button>
        <label class="np-matrix__all">
          <input
            type="checkbox"
            :checked="stateOf(namesOfSpace(space)) === 'all'"
            :indeterminate.prop="stateOf(namesOfSpace(space)) === 'some'"
            :disabled="readonly || editable(namesOfSpace(space)).length === 0"
            @change="setAll(namesOfSpace(space), $event.target.checked)"
          />
          {{ __('Select all') }}
        </label>
      </header>

      <div v-if="isOpen(space.key)" class="np-matrix__subjects">
        <div v-for="subject in space.subjects" :key="subject.key" class="np-matrix__subject">
          <div class="np-matrix__subject-label">
            <label class="np-matrix__all">
              <input
                type="checkbox"
                :checked="stateOf(namesOf(subject)) === 'all'"
                :indeterminate.prop="stateOf(namesOf(subject)) === 'some'"
                :disabled="readonly || editable(namesOf(subject)).length === 0"
                @change="setAll(namesOf(subject), $event.target.checked)"
              />
              <strong :title="subject.description">{{ subject.label }}</strong>
            </label>
          </div>

          <div class="np-matrix__permissions">
            <label
              v-for="permission in subject.permissions"
              :key="permission.name"
              class="np-matrix__permission"
              :class="{ 'np-matrix__permission--implied': isImplied(permission.name), 'np-matrix__permission--scoped': permission.scope !== null }"
              :title="titleOf(permission)"
            >
              <input
                type="checkbox"
                :checked="isGranted(permission.name) || isImplied(permission.name)"
                :disabled="readonly || isImplied(permission.name) || isUngrantable(permission.name)"
                @change="$emit('change', [permission.name], $event.target.checked)"
              />
              {{ permission.label }}
            </label>
          </div>
        </div>
      </div>
    </section>

    <p v-if="visibleTree.length === 0" class="np-muted np-pad">{{ __('No permissions found.') }}</p>
  </div>
</template>

<script>
/**
 * The permissions of a role, grouped space → subject → action and scope. A permission another one
 * implies shows ticked and greyed out; one the user may not grant is disabled with the reason.
 */
export default {
  props: {
    tree: { type: Array, required: true },
    granted: { type: Array, required: true },
    impliedBy: { type: Object, default: () => ({}) },
    ungrantable: { type: Object, default: () => ({}) },
    readonly: { type: Boolean, default: false },
  },

  emits: ['change'],

  data: () => ({ search: '', closed: [] }),

  computed: {
    grantedSet() {
      return new Set(this.granted)
    },

    labels() {
      const labels = {}

      this.tree.forEach(space =>
        space.subjects.forEach(subject =>
          subject.permissions.forEach(permission => {
            labels[permission.name] = `${subject.label}: ${permission.label}`
          })
        )
      )

      return labels
    },

    visibleTree() {
      const search = this.search.trim().toLowerCase()

      if (search === '') {
        return this.tree
      }

      return this.tree
        .map(space => ({
          ...space,
          subjects: space.subjects
            .map(subject =>
              subject.label.toLowerCase().includes(search)
                ? subject
                : { ...subject, permissions: subject.permissions.filter(permission => this.matches(permission, search)) }
            )
            .filter(subject => subject.permissions.length > 0),
        }))
        .filter(space => space.subjects.length > 0)
    },
  },

  methods: {
    matches(permission, search) {
      return permission.label.toLowerCase().includes(search) || permission.name.toLowerCase().includes(search)
    },

    isOpen(key) {
      return this.search.trim() !== '' || !this.closed.includes(key)
    },

    toggleOpen(key) {
      this.closed = this.closed.includes(key) ? this.closed.filter(closed => closed !== key) : [...this.closed, key]
    },

    isGranted(name) {
      return this.grantedSet.has(name)
    },

    /**
     * Implied by a granted name, and not granted itself.
     */
    isImplied(name) {
      return !this.isGranted(name) && (this.impliedBy[name] ?? []).some(implying => this.grantedSet.has(implying))
    },

    isUngrantable(name) {
      return !this.isGranted(name) && name in this.ungrantable
    },

    titleOf(permission) {
      if (this.isImplied(permission.name)) {
        const implying = this.impliedBy[permission.name].filter(name => this.grantedSet.has(name))

        return this.__('Follows from :permissions', { permissions: implying.map(name => this.labels[name] ?? name).join(', ') })
      }

      return this.isUngrantable(permission.name) ? this.ungrantable[permission.name] : permission.name
    },

    namesOf(subject) {
      return subject.permissions.map(permission => permission.name)
    },

    namesOfSpace(space) {
      return space.subjects.flatMap(subject => this.namesOf(subject))
    },

    editable(names) {
      return names.filter(name => !this.isImplied(name) && !this.isUngrantable(name))
    },

    stateOf(names) {
      const granted = names.filter(name => this.isGranted(name) || this.isImplied(name)).length

      return granted === 0 ? 'none' : granted === names.length ? 'all' : 'some'
    },

    setAll(names, checked) {
      this.$emit('change', this.editable(names), checked)
    },
  },
}
</script>
