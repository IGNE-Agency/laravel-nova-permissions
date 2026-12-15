<template>
  <span class="np-dots">
    <span
      v-for="space in summary"
      :key="space.space"
      class="np-dot"
      :class="`np-dot--${space.state}`"
      :title="titleOf(space)"
      :aria-label="titleOf(space)"
    >{{ symbols[space.state] }}</span>
  </span>
</template>

<script>
/**
 * One dot per space: ● the whole space, ◐ part of it, ○ none of it. Hovering a dot lists the
 * permissions it stands for.
 */
export default {
  props: {
    summary: { type: Array, required: true },
  },

  data: () => ({
    symbols: { full: '●', partial: '◐', none: '○' },
  }),

  methods: {
    titleOf(space) {
      const heading = `${space.label}: ${space.grantedNames.length}/${space.total}`

      return space.grantedNames.length === 0 ? heading : `${heading}\n${space.grantedNames.join('\n')}`
    },
  },
}
</script>
