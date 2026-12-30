import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authApi } from '@/api/auth'
import { setUnauthorizedHandler, TOKEN_KEY } from '@/api/client'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem(TOKEN_KEY) || null)
  const initialized = ref(false)
  const loading = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value && user.value))
  const isAdmin = computed(() => user.value?.role === 'admin')

  function clearAuth() {
    user.value = null
    token.value = null
    localStorage.removeItem(TOKEN_KEY)
  }

  setUnauthorizedHandler(() => {
    clearAuth()
  })

  async function init() {
    if (initialized.value) return
    if (!token.value) {
      initialized.value = true
      return
    }
    try {
      const { data } = await authApi.me()
      user.value = data.user
    } catch {
      clearAuth()
    } finally {
      initialized.value = true
    }
  }

  async function login(credentials) {
    loading.value = true
    try {
      const { data } = await authApi.login(credentials)
      token.value = data.token
      user.value = data.user
      localStorage.setItem(TOKEN_KEY, data.token)
      initialized.value = true
      return data
    } finally {
      loading.value = false
    }
  }

  async function register(payload) {
    loading.value = true
    try {
      const { data } = await authApi.register(payload)
      token.value = data.token
      user.value = data.user
      localStorage.setItem(TOKEN_KEY, data.token)
      initialized.value = true
      return data
    } finally {
      loading.value = false
    }
  }

  async function loginWithToken(newToken) {
    loading.value = true
    token.value = newToken
    localStorage.setItem(TOKEN_KEY, newToken)
    try {
      const { data } = await authApi.me()
      user.value = data.user
      initialized.value = true
      return data.user
    } catch (err) {
      clearAuth()
      throw err
    } finally {
      loading.value = false
    }
  }

  async function updateProfile(payload) {
    loading.value = true
    try {
      const { data } = await authApi.updateProfile(payload)
      user.value = data.user
      return data
    } finally {
      loading.value = false
    }
  }

  async function logout() {
    try {
      if (token.value) {
        await authApi.logout()
      }
    } catch {
      // Ignore logout network error when clearing session locally
    } finally {
      clearAuth()
    }
  }

  return {
    user,
    token,
    initialized,
    loading,
    isAuthenticated,
    isAdmin,
    init,
    login,
    register,
    loginWithToken,
    updateProfile,
    logout,
    clearAuth,
  }
})
