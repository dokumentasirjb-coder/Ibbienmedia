import client from './client'

export const authApi = {
  register(payload) {
    return client.post('/auth/register', payload)
  },
  login(payload) {
    return client.post('/auth/login', payload)
  },
  me() {
    return client.get('/auth/me')
  },
  updateProfile(payload) {
    return client.put('/auth/profile', payload)
  },
  logout() {
    return client.post('/auth/logout')
  },
}
