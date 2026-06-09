import { apiClient } from '@/api/client'
import type { components } from '@/api/generated'

type User = components['schemas']['User']
type StoreUserRequest = components['schemas']['StoreUserRequest']
type UpdateUserRequest = components['schemas']['UpdateUserRequest']
type UserListResponse = components['schemas']['UserListResponse']

export interface UserListParams {
  search?: string
  role?: 'super_admin' | 'manager' | 'coach' | 'member'
  branch_id?: string
  sort_by?: string
  sort_order?: 'asc' | 'desc'
  per_page?: number
  page?: number
}

export const UserService = {
  async list(params?: UserListParams): Promise<UserListResponse> {
    const response = await apiClient.get<UserListResponse>('/users', { params })
    return response.data
  },

  async get(id: string): Promise<{ status?: string; message?: string; data?: User }> {
    const response = await apiClient.get<{ status?: string; message?: string; data?: User }>(`/users/${id}`)
    return response.data
  },

  async create(payload: StoreUserRequest): Promise<{ status?: string; message?: string; data?: User }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: User }>('/users', payload)
    return response.data
  },

  async update(id: string, payload: UpdateUserRequest): Promise<{ status?: string; message?: string; data?: User }> {
    const response = await apiClient.put<{ status?: string; message?: string; data?: User }>(`/users/${id}`, payload)
    return response.data
  },

  async delete(id: string): Promise<components['schemas']['SuccessResponse']> {
    const response = await apiClient.delete<components['schemas']['SuccessResponse']>(`/users/${id}`)
    return response.data
  },

  async activate(id: string): Promise<{ status?: string; message?: string; data?: User }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: User }>(`/users/${id}/activate`)
    return response.data
  },

  async deactivate(id: string): Promise<{ status?: string; message?: string; data?: User }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: User }>(`/users/${id}/deactivate`)
    return response.data
  },

  async resetPassword(id: string, password: string): Promise<{ status?: string; message?: string; data?: User }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: User }>(`/users/${id}/reset-password`, { password })
    return response.data
  },

  async assignRole(id: string, role: 'super_admin' | 'manager' | 'coach' | 'member'): Promise<{ status?: string; message?: string; data?: User }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: User }>(`/users/${id}/assign-role`, { role })
    return response.data
  },

  async assignBranch(id: string, branchId: string | null): Promise<{ status?: string; message?: string; data?: User }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: User }>(`/users/${id}/assign-branch`, { branch_id: branchId })
    return response.data
  },
}
