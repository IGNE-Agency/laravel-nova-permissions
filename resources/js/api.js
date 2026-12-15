/**
 * The tool's JSON API. Every call goes through Nova.request(), so Nova's CSRF and session
 * handling apply. A refused change rejects with the RFC 9457 problem the server sent.
 */
const base = '/nova-vendor/nova-permissions'

function call(method, path, data = undefined, params = undefined) {
  return Nova.request({ method, url: `${base}${path}`, data, params })
    .then(response => response.data)
    .catch(error => {
      throw problemOf(error)
    })
}

/**
 * The problem of a failed request: the server's detail and code, or a general message.
 */
export function problemOf(error) {
  const problem = error?.response?.data ?? {}

  return {
    code: problem.code ?? 'unknown',
    detail: problem.detail ?? problem.title ?? Nova.app.config.globalProperties.__('Something went wrong.'),
    errors: problem.errors ?? {},
  }
}

export default {
  roles: () => call('get', '/roles'),
  tree: () => call('get', '/tree'),
  role: key => call('get', `/roles/${key}`),
  createRole: name => call('post', '/roles', { name }),
  renameRole: (key, name) => call('patch', `/roles/${key}`, { name }),
  deleteRole: key => call('delete', `/roles/${key}`),
  copyPreview: key => call('post', `/roles/${key}/copy-preview`),
  copyRole: (key, name) => call('post', `/roles/${key}/copy`, { name }),
  updatePermissions: (key, grant, revoke) => call('patch', `/roles/${key}/permissions`, { grant, revoke }),
  roleUsers: (key, search, pageNumber) => call('get', `/roles/${key}/users`, undefined, { search, pageNumber, pageSize: 25 }),
  users: search => call('get', '/users', undefined, { search, pageSize: 10 }),
  assign: (key, user) => call('post', `/roles/${key}/users`, { user }),
  remove: (key, user) => call('delete', `/roles/${key}/users/${user}`),
}
