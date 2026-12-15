<template>
  <div class="np-page">
    <Head :title="__('Roles and permissions')" />
    <Heading class="mb-6">{{ __('Roles and permissions') }}</Heading>

    <div v-if="loadError" class="np-error">{{ loadError }}</div>

    <div class="np-layout">
      <Card class="np-layout__roles">
        <RoleList
          :roles="roles"
          :selected-key="selectedKey"
          :may-create="mayCreate"
          :create-denial-reason="createDenialReason"
          @select="key => guard(() => select(key))"
          @create="guard(() => openDialog('create'))"
        />
      </Card>

      <Card class="np-layout__role">
        <p v-if="role === null" class="np-muted np-pad">{{ __('Choose a role to see its permissions.') }}</p>

        <template v-else>
          <header class="np-role-header">
            <h2 class="np-role-header__name">
              <span v-if="role.isAppRole" class="np-badge">{{ __('App role') }}</span>
              {{ role.name }}
            </h2>
            <div class="np-role-header__actions">
              <button
                type="button"
                class="np-button"
                :disabled="!role.mayRename"
                :title="role.mayRename ? '' : role.renameDenialReason"
                @click="guard(() => openDialog('rename'))"
              >
                {{ __('Rename') }}
              </button>
              <button type="button" class="np-button" :disabled="!mayCreate" :title="mayCreate ? '' : createDenialReason" @click="guard(openCopy)">
                {{ __('Copy') }}
              </button>
              <button
                type="button"
                class="np-button np-button--danger"
                :disabled="!mayDeleteNow"
                :title="deleteTitle"
                @click="guard(() => openDialog('delete'))"
              >
                {{ __('Delete') }}
              </button>
            </div>
          </header>

          <LockedBanner v-if="!role.mayEdit" :reason="role.editDenialReason" />

          <nav class="np-tabs" role="tablist">
            <button type="button" role="tab" class="np-tab" :aria-selected="tab === 'permissions'" @click="tab = 'permissions'">{{ __('Permissions') }}</button>
            <button type="button" role="tab" class="np-tab" :aria-selected="tab === 'users'" @click="guard(() => (tab = 'users'))">
              {{ __('Users') }} ({{ role.holderCount }})
            </button>
          </nav>

          <template v-if="tab === 'permissions'">
            <ChangeSummary
              v-if="isDirty"
              :grant="grant"
              :revoke="revoke"
              :labels="labels"
              :error="saveError"
              :busy="busy"
              @cancel="discard"
              @save="save"
            />
            <PermissionMatrix
              :tree="tree"
              :granted="draft"
              :implied-by="role.impliedBy"
              :ungrantable="role.ungrantable"
              :readonly="!role.mayEdit"
              @change="change"
            />
          </template>

          <RoleUsersTab v-else :role-key="role.key" :may-edit="role.mayEdit" @changed="reload" />
        </template>
      </Card>
    </div>

    <RoleNameDialog
      v-if="dialog === 'create'"
      :title="__('New role')"
      :submit-label="__('Create')"
      :error="dialogError"
      :busy="busy"
      @submit="create"
      @close="closeDialog"
    />
    <RoleNameDialog
      v-if="dialog === 'rename'"
      :title="__('Rename :role', { role: role.name })"
      :submit-label="__('Rename')"
      :initial-name="role.name"
      :error="dialogError"
      :busy="busy"
      @submit="rename"
      @close="closeDialog"
    />
    <CopyRoleDialog
      v-if="dialog === 'copy'"
      :role="role"
      :ungrantable="copyUngrantable"
      :labels="labels"
      :loading="copyLoading"
      :error="dialogError"
      :busy="busy"
      @submit="copy"
      @close="closeDialog"
    />
    <DialogFrame v-if="dialog === 'delete'" :title="__('Delete :role', { role: role.name })" @close="closeDialog">
      <p>{{ __('Delete this role? This cannot be undone.') }}</p>
      <p v-if="dialogError" class="np-error">{{ dialogError }}</p>
      <template #footer>
        <button type="button" class="np-button" @click="closeDialog">{{ __('Cancel') }}</button>
        <button type="button" class="np-button np-button--danger" :disabled="busy" @click="destroy">{{ __('Delete') }}</button>
      </template>
    </DialogFrame>
    <UnsavedChangesDialog v-if="pendingAction !== null" @stay="pendingAction = null" @discard="leave" />
  </div>
</template>

<script>
import api from '../api'
import ChangeSummary from '../components/ChangeSummary.vue'
import CopyRoleDialog from '../components/CopyRoleDialog.vue'
import DialogFrame from '../components/DialogFrame.vue'
import LockedBanner from '../components/LockedBanner.vue'
import PermissionMatrix from '../components/PermissionMatrix.vue'
import RoleList from '../components/RoleList.vue'
import RoleNameDialog from '../components/RoleNameDialog.vue'
import RoleUsersTab from '../components/RoleUsersTab.vue'
import UnsavedChangesDialog from '../components/UnsavedChangesDialog.vue'

/**
 * The role management page: the roles on the left, the chosen role's permissions and users on the
 * right. Changes to the permissions are a draft until saved, and never lost without asking.
 */
export default {
  components: {
    ChangeSummary,
    CopyRoleDialog,
    DialogFrame,
    LockedBanner,
    PermissionMatrix,
    RoleList,
    RoleNameDialog,
    RoleUsersTab,
    UnsavedChangesDialog,
  },

  data: () => ({
    roles: [],
    tree: [],
    mayCreate: false,
    createDenialReason: null,
    selectedKey: null,
    role: null,
    draft: [],
    tab: 'permissions',
    dialog: null,
    dialogError: null,
    copyUngrantable: [],
    copyLoading: false,
    saveError: null,
    loadError: null,
    busy: false,
    pendingAction: null,
    removeBeforeVisit: null,
  }),

  computed: {
    grant() {
      const saved = new Set(this.role?.permissionNames ?? [])

      return this.draft.filter(name => !saved.has(name))
    },

    revoke() {
      const draft = new Set(this.draft)

      return (this.role?.permissionNames ?? []).filter(name => !draft.has(name))
    },

    isDirty() {
      return this.grant.length > 0 || this.revoke.length > 0
    },

    labels() {
      const labels = {}

      this.tree.forEach(space =>
        space.subjects.forEach(subject =>
          subject.permissions.forEach(permission => {
            labels[permission.name] = `${space.label} › ${subject.label}: ${permission.label}`
          })
        )
      )

      return labels
    },

    mayDeleteNow() {
      return this.role.mayDelete && this.role.holderCount === 0
    },

    deleteTitle() {
      if (!this.role.mayDelete) {
        return this.role.deleteDenialReason
      }

      return this.role.holderCount > 0 ? this.__(':count users still have this role', { count: this.role.holderCount }) : ''
    },
  },

  async mounted() {
    window.addEventListener('beforeunload', this.warnBeforeUnload)
    this.removeBeforeVisit = Nova.$router.on('before', this.warnBeforeVisit)

    try {
      const [roles, tree] = await Promise.all([api.roles(), api.tree()])
      this.applyRoles(roles)
      this.tree = tree.data
    } catch (problem) {
      this.loadError = problem.detail
    }
  },

  beforeUnmount() {
    window.removeEventListener('beforeunload', this.warnBeforeUnload)
    this.removeBeforeVisit?.()
  },

  methods: {
    applyRoles(roles) {
      this.roles = roles.data
      this.mayCreate = roles.meta.mayCreate
      this.createDenialReason = roles.meta.createDenialReason
    },

    applyRole(role) {
      this.role = role
      this.selectedKey = role.key
      this.draft = [...role.permissionNames]
      this.saveError = null
    },

    async reload() {
      const [roles, role] = await Promise.all([api.roles(), api.role(this.role.key)])
      this.applyRoles(roles)
      this.applyRole(role.data)
    },

    async select(key) {
      try {
        this.applyRole((await api.role(key)).data)
        this.tab = 'permissions'
      } catch (problem) {
        Nova.error(problem.detail)
      }
    },

    /**
     * Run the action now, or after the user agreed to discard their unsaved changes.
     */
    guard(action) {
      if (this.isDirty) {
        this.pendingAction = action
      } else {
        action()
      }
    },

    leave() {
      const action = this.pendingAction
      this.pendingAction = null
      this.draft = [...this.role.permissionNames]
      action()
    },

    warnBeforeUnload(event) {
      if (this.isDirty) {
        event.preventDefault()
        event.returnValue = ''
      }
    },

    warnBeforeVisit(event) {
      if (!this.isDirty) {
        return true
      }

      const url = event.detail.visit.url.href
      this.pendingAction = () => Nova.$router.visit(url)
      event.preventDefault()

      return false
    },

    change(names, checked) {
      const draft = new Set(this.draft)
      names.forEach(name => (checked ? draft.add(name) : draft.delete(name)))
      this.draft = [...draft]
    },

    discard() {
      this.draft = [...this.role.permissionNames]
      this.saveError = null
    },

    async save() {
      this.busy = true
      this.saveError = null

      try {
        this.applyRole((await api.updatePermissions(this.role.key, this.grant, this.revoke)).data)
        this.applyRoles(await api.roles())
        Nova.success(this.__('The role was saved.'))
      } catch (problem) {
        this.saveError = problem.detail
      } finally {
        this.busy = false
      }
    },

    openDialog(dialog) {
      this.dialog = dialog
      this.dialogError = null
    },

    closeDialog() {
      this.dialog = null
      this.dialogError = null
    },

    async openCopy() {
      this.openDialog('copy')
      this.copyLoading = true

      try {
        this.copyUngrantable = (await api.copyPreview(this.role.key)).data.ungrantable
      } catch (problem) {
        this.dialogError = problem.detail
      } finally {
        this.copyLoading = false
      }
    },

    async submitDialog(request, success) {
      this.busy = true
      this.dialogError = null

      try {
        const role = await request()
        this.closeDialog()
        this.applyRoles(await api.roles())

        if (role !== null) {
          this.applyRole(role.data)
        }

        Nova.success(success)
      } catch (problem) {
        this.dialogError = problem.errors?.name?.[0] ?? problem.detail
      } finally {
        this.busy = false
      }
    },

    create(name) {
      return this.submitDialog(() => api.createRole(name), this.__('The role was created.'))
    },

    rename(name) {
      return this.submitDialog(() => api.renameRole(this.role.key, name), this.__('The role was renamed.'))
    },

    copy(name) {
      return this.submitDialog(() => api.copyRole(this.role.key, name), this.__('The role was copied.'))
    },

    async destroy() {
      await this.submitDialog(async () => {
        await api.deleteRole(this.role.key)

        return null
      }, this.__('The role was deleted.'))

      if (this.dialog === null) {
        this.role = null
        this.selectedKey = null
      }
    },
  },
}
</script>
