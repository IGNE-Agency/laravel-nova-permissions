<template>
  <DefaultField
    :field="currentField"
    :errors="errors"
    :show-help-text="showHelpText"
    :full-width-content="fullWidthContent"
  >
    <template #field>
      <div class="np-field np-role-choices">
        <label
          v-for="option in currentField.options"
          :key="option.key"
          v-tooltip="option.reason || null"
          class="np-role-choice"
          :class="{ 'np-role-choice--locked': isLocked(option) }"
        >
          <input
            v-model="chosenKeys"
            type="checkbox"
            class="checkbox"
            :value="option.key"
            :disabled="isLocked(option)"
            :dusk="`${field.attribute}-${option.key}`"
          />
          <span>{{ option.name }}</span>
        </label>
        <p v-if="currentField.options.length === 0" class="np-muted">{{ __('No roles found.') }}</p>
      </div>
    </template>
  </DefaultField>
</template>

<script>
import { FormField, HandlesValidationErrors } from 'laravel-nova'

/**
 * The roles field on a create or update form: a checkbox per role. A role the editor may not give
 * this user or take away is locked, with the reason as tooltip. Sends the chosen role keys as JSON.
 */
export default {
  mixins: [FormField, HandlesValidationErrors],

  data: () => ({
    chosenKeys: [],
  }),

  methods: {
    setInitialValue() {
      this.chosenKeys = (this.currentField.value || []).map(role => role.key)
    },

    fill(formData) {
      this.fillIfVisible(formData, this.fieldAttribute, JSON.stringify(this.chosenKeys))
    },

    isLocked(option) {
      return this.currentlyIsReadonly || !option.assignable
    },
  },
}
</script>
