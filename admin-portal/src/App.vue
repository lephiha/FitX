<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const handleLogoutRedirect = () => {
  authStore.logout()
  router.push({ name: 'Login' })
}

onMounted(() => {
  window.addEventListener('fitx-auth-logout', handleLogoutRedirect)
})

onUnmounted(() => {
  window.removeEventListener('fitx-auth-logout', handleLogoutRedirect)
})
</script>

<template>
  <router-view />
</template>

