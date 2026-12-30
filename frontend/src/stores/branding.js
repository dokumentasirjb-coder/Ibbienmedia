import { defineStore } from 'pinia'
import { ref } from 'vue'
import { settingsApi } from '@/api/settings'

export const useBrandingStore = defineStore('branding', () => {
  const siteName = ref('Ibbien Media')
  const siteTagline = ref('Inventaris Alat')
  const logoUrl = ref(null)
  const faviconUrl = ref(null)
  const googleLoginEnabled = ref(false)
  const loaded = ref(false)

  function updateFavicon(url) {
    if (!url || typeof document === 'undefined') return
    let link = document.querySelector("link[rel~='icon']")
    if (!link) {
      link = document.createElement('link')
      link.rel = 'icon'
      document.head.appendChild(link)
    }
    link.href = url
  }

  function apply(data) {
    if (!data) return
    siteName.value = data.site_name || 'Ibbien Media'
    siteTagline.value = data.site_tagline || 'Inventaris Alat'
    logoUrl.value = data.logo_url || null
    faviconUrl.value = data.favicon_url || null
    googleLoginEnabled.value = Boolean(data.google_login_enabled)

    if (typeof document !== 'undefined') {
      document.title = `${siteName.value} — ${siteTagline.value}`
      if (faviconUrl.value) {
        updateFavicon(faviconUrl.value)
      }
    }
  }

  async function load() {
    try {
      const { data } = await settingsApi.getPublic()
      apply(data.data)
    } catch {
      // Fallback gracefully to default branding
    } finally {
      loaded.value = true
    }
  }

  return {
    siteName,
    siteTagline,
    logoUrl,
    faviconUrl,
    googleLoginEnabled,
    loaded,
    apply,
    load,
  }
})
