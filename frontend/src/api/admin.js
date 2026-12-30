import client from './client'

export const adminApi = {
  getDashboard() {
    return client.get('/admin/dashboard')
  },

  // Loans
  getLoans(params = {}) {
    return client.get('/admin/loans', { params })
  },
  approveLoan(id, payload = {}) {
    return client.post(`/admin/loans/${id}/approve`, payload)
  },
  rejectLoan(id, payload) {
    return client.post(`/admin/loans/${id}/reject`, payload)
  },
  borrowLoan(id, payload = {}) {
    return client.post(`/admin/loans/${id}/borrow`, payload)
  },
  returnLoan(id, payload) {
    return client.post(`/admin/loans/${id}/return`, payload)
  },

  // Items
  getItems(params = {}) {
    return client.get('/admin/items', { params })
  },
  createItem(formData) {
    return client.post('/admin/items', formData)
  },
  updateItem(id, formData) {
    return client.post(`/admin/items/${id}`, formData)
  },
  deleteItem(id) {
    return client.delete(`/admin/items/${id}`)
  },

  // Categories
  getCategories() {
    return client.get('/admin/categories')
  },
  createCategory(payload) {
    return client.post('/admin/categories', payload)
  },
  updateCategory(id, payload) {
    return client.put(`/admin/categories/${id}`, payload)
  },
  deleteCategory(id) {
    return client.delete(`/admin/categories/${id}`)
  },

  // Users
  getUsers(params = {}) {
    return client.get('/admin/users', { params })
  },
  updateUser(id, payload) {
    return client.patch(`/admin/users/${id}`, payload)
  },
}
