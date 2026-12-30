<script setup>
import { onMounted } from 'vue'
import { useBrandingStore } from '@/stores/branding'
import ToastContainer from '@/components/ToastContainer.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'

const brandingStore = useBrandingStore()

onMounted(() => {
  brandingStore.load()
})
</script>

<template>
  <router-view />
  <ToastContainer />
  <ConfirmDialog />
</template>
