import { useMutation } from '@tanstack/vue-query'
import { AuthService } from '@/services/auth.service'
import { useAuthStore } from '@/stores/auth'
import type { components } from '@/api/generated'

type LoginRequest = components['schemas']['LoginRequest']

export function useAuth() {
  const authStore = useAuthStore()

  const loginMutation = useMutation({
    mutationFn: (credentials: LoginRequest) => AuthService.login(credentials),
    onSuccess: (data) => {
      authStore.login(data)
    },
  })

  const logoutMutation = useMutation({
    mutationFn: () => AuthService.logout(),
    onSuccess: () => {
      authStore.logout()
    },
    onError: () => {
      // Force logout in state even if API fails
      authStore.logout()
    }
  })

  return {
    login: loginMutation.mutateAsync,
    isLoggingIn: loginMutation.isPending,
    loginError: loginMutation.error,
    
    logout: logoutMutation.mutateAsync,
    isLoggingOut: logoutMutation.isPending,
  }
}
