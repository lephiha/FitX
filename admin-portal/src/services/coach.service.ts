import { apiClient } from '@/api/client'
import type { components } from '@/api/generated'

type Coach = components['schemas']['Coach']
type StoreCoachRequest = components['schemas']['StoreCoachRequest']
type UpdateCoachRequest = components['schemas']['UpdateCoachRequest']
type CoachListResponse = components['schemas']['CoachListResponse']

export interface CoachListParams {
  search?: string
  specialty?: string
  status?: 'active' | 'inactive'
  branch_id?: string
  sort_by?: string
  sort_order?: 'asc' | 'desc'
  per_page?: number
}

export const CoachService = {
  async list(params?: CoachListParams): Promise<CoachListResponse> {
    const response = await apiClient.get<CoachListResponse>('/coaches', { params })
    return response.data
  },

  async get(id: string): Promise<{ status?: string; message?: string; data?: Coach }> {
    const response = await apiClient.get<{ status?: string; message?: string; data?: Coach }>(`/coaches/${id}`)
    return response.data
  },

  async create(payload: StoreCoachRequest): Promise<{ status?: string; message?: string; data?: Coach }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: Coach }>('/coaches', payload)
    return response.data
  },

  async update(id: string, payload: UpdateCoachRequest): Promise<{ status?: string; message?: string; data?: Coach }> {
    const response = await apiClient.put<{ status?: string; message?: string; data?: Coach }>(`/coaches/${id}`, payload)
    return response.data
  },

  async delete(id: string): Promise<components['schemas']['SuccessResponse']> {
    const response = await apiClient.delete<components['schemas']['SuccessResponse']>(`/coaches/${id}`)
    return response.data
  },

  async activate(id: string): Promise<{ status?: string; message?: string; data?: Coach }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: Coach }>(`/coaches/${id}/activate`)
    return response.data
  },

  async deactivate(id: string): Promise<{ status?: string; message?: string; data?: Coach }> {
    const response = await apiClient.post<{ status?: string; message?: string; data?: Coach }>(`/coaches/${id}/deactivate`)
    return response.data
  },
}
