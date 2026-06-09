import { apiClient } from '@/api/client'
import type { components } from '@/api/generated'

type LoginRequest = components['schemas']['LoginRequest']
type LoginResponse = components['schemas']['LoginResponse']
type User = components['schemas']['User']

export const AuthService = {
  async login(payload: LoginRequest): Promise<LoginResponse> {
    const response = await apiClient.post<LoginResponse>('/auth/login', payload)
    return response.data
  },

  async logout(): Promise<components['schemas']['SuccessResponse']> {
    const response = await apiClient.post<components['schemas']['SuccessResponse']>('/auth/logout')
    return response.data
  },

  async refresh(): Promise<LoginResponse> {
    const response = await apiClient.post<LoginResponse>('/auth/refresh')
    return response.data
  },

  async getMe(): Promise<{ status?: string; message?: string; data?: User }> {
    const response = await apiClient.get<{ status?: string; message?: string; data?: User }>('/auth/me')
    return response.data
  },
}
