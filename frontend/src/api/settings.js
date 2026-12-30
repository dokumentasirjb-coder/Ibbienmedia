import client from './client'

export const settingsApi = {
  getPublic() {
    return client.get('/settings/public')
  },
  getAdmin() {
    return client.get('/admin/settings')
  },
  updateAdmin(formData) {
    return client.post('/admin/settings', formData)
  },
}
