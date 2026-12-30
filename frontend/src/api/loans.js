import client from './client'

export const loansApi = {
  getMyLoans(params = {}) {
    return client.get('/loans', { params })
  },
  createLoan(payload) {
    return client.post('/loans', payload)
  },
  getLoan(id) {
    return client.get(`/loans/${id}`)
  },
  cancelLoan(id) {
    return client.post(`/loans/${id}/cancel`)
  },
}
