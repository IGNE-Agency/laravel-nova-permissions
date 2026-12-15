<template>
  <div class="np-users">
    <div v-if="mayEdit" class="np-users__picker">
      <input
        v-model="pickerSearch"
        type="search"
        class="np-input"
        :placeholder="__('Find a user to add')"
        :aria-label="__('Find a user to add')"
        @input="findCandidates"
      />
      <ul v-if="candidates.length > 0" class="np-users__candidates">
        <li v-for="user in candidates" :key="user.key">
          <span>{{ user.title }}</span>
          <button type="button" class="np-button" :disabled="busy" @click="add(user)">{{ __('Add') }}</button>
        </li>
      </ul>
    </div>

    <input
      v-model="search"
      type="search"
      class="np-input"
      :placeholder="__('Search users')"
      :aria-label="__('Search users')"
      @input="load(1)"
    />

    <p v-if="error" class="np-error">{{ error }}</p>
    <p v-if="!loading && users.length === 0" class="np-muted np-pad">{{ __('Nobody has this role.') }}</p>

    <ul class="np-users__list">
      <li v-for="user in users" :key="user.key">
        <span>{{ user.title }}</span>
        <button
          type="button"
          class="np-button"
          :disabled="busy || !user.mayRemove"
          :title="user.mayRemove ? '' : user.removeDenialReason"
          @click="remove(user)"
        >
          {{ __('Remove') }}
        </button>
      </li>
    </ul>

    <div v-if="meta.lastPage > 1" class="np-users__pages">
      <button type="button" class="np-button" :disabled="meta.pageNumber <= 1" @click="load(meta.pageNumber - 1)">{{ __('Previous') }}</button>
      <span class="np-muted">{{ __(':page of :pages', { page: meta.pageNumber, pages: meta.lastPage }) }}</span>
      <button type="button" class="np-button" :disabled="meta.pageNumber >= meta.lastPage" @click="load(meta.pageNumber + 1)">{{ __('Next') }}</button>
    </div>
  </div>
</template>

<script>
import api from '../api'

/**
 * The users of a role: a paginated list to search and remove from, and a picker to add users.
 */
export default {
  props: {
    roleKey: { type: String, required: true },
    mayEdit: { type: Boolean, default: false },
  },

  emits: ['changed'],

  data: () => ({
    users: [],
    meta: { pageNumber: 1, lastPage: 1 },
    search: '',
    pickerSearch: '',
    candidates: [],
    loading: false,
    busy: false,
    error: null,
  }),

  watch: {
    roleKey() {
      this.search = ''
      this.load(1)
    },
  },

  mounted() {
    this.load(1)
  },

  methods: {
    async load(pageNumber) {
      this.loading = true

      try {
        const page = await api.roleUsers(this.roleKey, this.search || undefined, pageNumber)
        this.users = page.data
        this.meta = page.meta
      } catch (problem) {
        this.error = problem.detail
      } finally {
        this.loading = false
      }
    },

    async findCandidates() {
      const search = this.pickerSearch.trim()

      if (search === '') {
        this.candidates = []

        return
      }

      try {
        this.candidates = (await api.users(search)).data
      } catch (problem) {
        this.error = problem.detail
      }
    },

    async add(user) {
      await this.change(() => api.assign(this.roleKey, user.key))
      this.pickerSearch = ''
      this.candidates = []
    },

    remove(user) {
      return this.change(() => api.remove(this.roleKey, user.key))
    },

    async change(request) {
      this.busy = true
      this.error = null

      try {
        await request()
        await this.load(this.meta.pageNumber)
        this.$emit('changed')
      } catch (problem) {
        this.error = problem.detail
      } finally {
        this.busy = false
      }
    },
  },
}
</script>
