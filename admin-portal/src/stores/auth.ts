import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { apiClient } from '@/api/client'
import type { components } from '@/api/generated'

type UserDTO = components['schemas']['User']
type LoginResponse = components['schemas']['LoginResponse']

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem('fitx_jwt_token'))
  const user = ref<UserDTO | null>(null)
  const isInitializing = ref(true)

  try {
    const savedUser = localStorage.getItem('fitx_user')
    if (savedUser) {
      user.value = JSON.parse(savedUser)
    }
  } catch (e) {
    console.error('Error parsing cached user', e)
  }

  const isAuthenticated = computed(() => !!token.value)
  const currentRole = computed(() => user.value?.role || null)

  const setUser = (newUser: UserDTO | null) => {
    user.value = newUser
    if (newUser) {
      localStorage.setItem('fitx_user', JSON.stringify(newUser))
    } else {
      localStorage.removeItem('fitx_user')
    }
  }

  const setToken = (newToken: string | null) => {
    token.value = newToken
    if (newToken) {
      localStorage.setItem('fitx_jwt_token', newToken)
    } else {
      localStorage.removeItem('fitx_jwt_token')
    }
  }

  const login = async (response: LoginResponse) => {
    if (response.data?.access_token && response.data?.user) {
      setToken(response.data.access_token)
      setUser(response.data.user)
    }
  }

  const logout = () => {
    setToken(null)
    setUser(null)
    localStorage.removeItem('fitx_jwt_token')
    localStorage.removeItem('fitx_user')
  }

  const fetchProfile = async () => {
    if (!token.value) return null
    try {
      const response = await apiClient.get('/auth/me')
      const profile = response.data?.data
      if (profile) {
        setUser(profile)
      }
      return profile
    } catch (error) {
      // If fetching profile fails (e.g. token expired), let axios interceptor handle it or logout
      logout()
      throw error;
    }
  }

  const initialize = async () => {
    isInitializing.value = true
    if (token.value) {
      try {
        await fetchProfile()
      } catch (e) {
        console.error('Failed to initialize session', e)
      }
    }
    isInitializing.value = false
  }

  return {
    token,
    user,
    isAuthenticated,
    currentRole,
    isInitializing,
    login,
    logout,
    fetchProfile,
    initialize,
  }
})
