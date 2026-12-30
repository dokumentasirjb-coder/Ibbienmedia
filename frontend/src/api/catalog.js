import client from './client'

export const catalogApi = {
  getCategories() {
    return client.get('/categories')
  },
  getItems(params = {}) {
    return client.get('/items', { params })
  },
  getItem(id) {
    return client.get(`/items/${id}`)
  },
}
