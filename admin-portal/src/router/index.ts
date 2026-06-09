import { createRouter, createWebHistory } from 'vue-router'
import { routes } from './routes'
import { useAuthStore } from '@/stores/auth'
import { usePermission } from '@/composables/usePermission'

export const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach(async (to, _from, next) => {
  const authStore = useAuthStore()

  // Initialize auth session (fetch profile if token is present but user profile is empty)
  if (authStore.isAuthenticated && !authStore.user) {
    try {
      await authStore.fetchProfile()
    } catch (e) {
      console.error('Failed to load profile on route change', e)
      authStore.logout()
      return next({ name: 'Login' })
    }
  }

  const { can } = usePermission()

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return next({ name: 'Login' })
  }

  if (to.meta.guestOnly && authStore.isAuthenticated) {
    return next({ name: 'Dashboard' })
  }

  // Permission Guard
  if (to.meta.requiredPermission && !can(to.meta.requiredPermission)) {
    console.warn(`User lacks permission ${to.meta.requiredPermission} for route ${to.path}`)
    return next({ name: 'Dashboard' }) // Redirect back to Dashboard
  }

  next()
})
