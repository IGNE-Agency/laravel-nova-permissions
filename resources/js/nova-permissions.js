/**
 * Registers the role management page and the role and permission fields with
 * Nova. Every component uses the Vue and Nova globals Nova provides.
 */
import NovaPermissionsPage from './pages/NovaPermissionsPage.vue'

Nova.booting(() => {
  Nova.inertia('NovaPermissions', NovaPermissionsPage)
})
