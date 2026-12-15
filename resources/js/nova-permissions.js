/**
 * Registers the role management page and the role and permission fields with
 * Nova. Every component uses the Vue and Nova globals Nova provides.
 */
import NovaPermissionsPage from './pages/NovaPermissionsPage.vue'
import PermissionsDetailField from './fields/permissions/DetailField.vue'
import PermissionsIndexField from './fields/permissions/IndexField.vue'
import RolesDetailField from './fields/roles/DetailField.vue'
import RolesFormField from './fields/roles/FormField.vue'
import RolesIndexField from './fields/roles/IndexField.vue'

Nova.booting(app => {
  Nova.inertia('NovaPermissions', NovaPermissionsPage)

  app.component('index-nova-permissions-roles-field', RolesIndexField)
  app.component('detail-nova-permissions-roles-field', RolesDetailField)
  app.component('form-nova-permissions-roles-field', RolesFormField)
  app.component('index-nova-permissions-permissions-field', PermissionsIndexField)
  app.component('detail-nova-permissions-permissions-field', PermissionsDetailField)
})
